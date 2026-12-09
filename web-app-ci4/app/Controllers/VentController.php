<?php

namespace App\Controllers;

use App\Libraries\CrueltySignals;
use App\Libraries\ExplicitCrisisGuard;
use App\Libraries\CrisisContext;
use App\Libraries\SafeSpaceScreening;
use App\Libraries\VentRiskAnalyzer;
use App\Libraries\VentProgress;
use App\Libraries\ViolentThreats;

class VentController extends BaseController
{
    public function index()
    {
        if (!$this->hasRole(0)) return $this->forbidden();
        return view('vent_form', [
            'phq9Items' => SafeSpaceScreening::PHQ9_ITEMS,
            'gad7Items' => SafeSpaceScreening::GAD7_ITEMS,
            'screeningOptions' => SafeSpaceScreening::OPTIONS,
            'questionnaireApproved' => SafeSpaceScreening::QUESTIONNAIRE_APPROVED,
        ]);
    }

    public function tracking()
    {
        if (!$this->hasRole(0)) return $this->forbidden();
        $progress = new VentProgress(\Config\Database::connect());
        $before = max(0, (int) $this->request->getGet('before'));
        $entries = $progress->available() ? $progress->entries((int) session()->get('user_id'), $before) : [];
        $hasMore = count($entries) > 50;
        return $this->response->setHeader('Cache-Control', 'private, no-store')->setBody(view('vent_tracking', [
            'entries' => array_slice($entries, 0, 50),
            'hasMore' => $hasMore,
        ]));
    }

    public function markUpdateRead(int $id)
    {
        if (!$this->hasRole(0)) return $this->forbidden();
        $progress = new VentProgress(\Config\Database::connect());
        if ($progress->available()) {
            $progress->markRead((int) session()->get('user_id'), $id);
        }
        return redirect()->to(site_url('student/vent/tracking'));
    }

    public static function mergeFollowUp(string $ventText, string $followUpNote = ''): string
    {
        $base = trim($ventText);
        $extra = trim($followUpNote);
        if ($base === '' || $extra === '') {
            return $base;
        }
        if (mb_stripos($base, 'Additional context:') !== false && mb_stripos($base, $extra) !== false) {
            return $base;
        }
        return $base . "\n\nAdditional context: " . $extra;
    }

    public static function normalizeEmotions(string $rawEmotions): string
    {
        $parts = preg_split('/\s*,\s*/', trim($rawEmotions)) ?: [];
        $clean = [];
        foreach ($parts as $part) {
            $label = trim(preg_replace('/\s+/', ' ', $part));
            if ($label !== '' && !in_array($label, $clean, true)) {
                $clean[] = mb_substr($label, 0, 40);
            }
        }
        return mb_substr(implode(',', $clean), 0, 255);
    }

    public function submit()
    {
        if (!$this->hasRole(0)) return $this->forbidden();
        try {
        $rawText = (string) ($this->request->getPost('vent_text') ?? '');
        $followUpNote = (string) ($this->request->getPost('follow_up_note') ?? '');
        $text = self::mergeFollowUp($rawText, $followUpNote);
        $userId = session()->get('user_id');
        if (empty($userId)) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Authentication required.']);
            }
            return redirect()->to('/login')->with('error', 'Authentication required. Please log in.');
        }

        // Security: Anti-Spam Rate Limiting (1 vent per 30 seconds)
        $lastSubmit = session()->get('last_vent_time');
        if ($lastSubmit && time() - $lastSubmit < 30) {
            $waitTime = 30 - (time() - $lastSubmit);
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => "Security Cooldown: Please wait {$waitTime} seconds before submitting again."]);
            }
            return redirect()->back()->with('error', "Security Cooldown: Please wait {$waitTime} seconds before submitting again.");
        }

        if ($text === '') {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Please enter text.']);
            }
            return redirect()->back()->with('error', 'Please enter some text before submitting.');
        }

        // Security: Input length validation (prevent memory abuse on ML service)
        if (mb_strlen($text) > 5000) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Your vent is too long. Please keep it under 5000 characters.']);
            }
            return redirect()->back()->withInput()->with('error', 'Your vent is too long. Please keep it under 5000 characters.');
        }

        // Required PHQ-9 + GAD-7 check-in and optional guardian safety question validation
        // Runs before any analysis call or rate-limit cooldown so drafts are preserved on error.
        $screening = SafeSpaceScreening::parse((array) $this->request->getPost());
        if (!$screening['ok']) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status' => 'error',
                    'message' => $screening['message'],
                ]);
            }
            return redirect()->back()->withInput()->with('error', $screening['message']);
        }

        // --- 1. CALL ML SERVICE FOR RISK ANALYSIS ---
        $mlApiBase = env('ML_API_URL') ?: (getenv('ML_API_URL') ?: 'https://ashlogg-student-shield-official.hf.space');
        $mlApiBase = rtrim($mlApiBase, '/');
        $mlApiKey  = trim((string) (env('ML_API_KEY') ?: getenv('ML_API_KEY') ?: ''));

        // The web database is the durable source for the student's 14-day risk
        // history. Sending only risk labels and timestamps avoids transmitting
        // previous vent text and survives Hugging Face container rebuilds.
        $db = \Config\Database::connect();
        \App\Libraries\ManilaTime::syncDatabaseSession($db);
        $riskHistory = [];
        try {
            $historyRows = $db->table('vent_logs')
                ->select('risk_level, created_at')
                ->where('user_id', $userId)
                ->where('created_at >=', \App\Libraries\ManilaTime::now('Y-m-d H:i:s', strtotime('-14 days')))
                ->where('deleted_at IS NULL')
                ->orderBy('created_at', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit(100)
                ->get()->getResultArray();

            foreach (array_reverse($historyRows) as $historyRow) {
                $historyRisk = strtoupper((string) ($historyRow['risk_level'] ?? ''));
                $historyDt = \App\Libraries\ManilaTime::parse((string) ($historyRow['created_at'] ?? ''));
                if (in_array($historyRisk, ['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'], true) && $historyDt !== null) {
                    $riskHistory[] = [
                        'risk_level' => $historyRisk,
                        'created_at' => $historyDt->format(\DateTimeInterface::ATOM),
                    ];
                }
            }
        } catch (\Throwable $historyError) {
            log_message('warning', 'Risk history query failed; continuing without trajectory history: ' . $historyError->getMessage());
        }
        
        // Handle potentially invalid UTF-8 (smart quotes) which makes json_encode return false
        $payloadData = [
            'raw_text' => $text,
            'student_id' => (string) $userId,
            'risk_history' => $riskHistory,
        ];
        $payload = json_encode($payloadData, JSON_INVALID_UTF8_SUBSTITUTE);
        if ($payload === false) {
            log_message('error', 'JSON encode failed: ' . json_last_error_msg());
            $payloadData['raw_text'] = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
            $payload = json_encode($payloadData);
        }

        $primary = $this->callPrimaryMlService($mlApiBase, $mlApiKey, $payload);
        $mlResult = $primary['data'] ?? null;
        $httpCode = (int) ($primary['httpCode'] ?? 0);
        if ($httpCode < 200 || $httpCode >= 300 || !VentRiskAnalyzer::valid($mlResult)) {
            log_message('warning', 'Primary vent analysis unavailable (HTTP {status}); checking configured fallback.', ['status' => $httpCode]);
            $groqResult = $this->callGroqFallback($text);
            if (\App\Libraries\VentRiskAnalyzer::valid($groqResult)) {
                $mlResult = $groqResult;
                $httpCode = 200;
            }
        }
        $assessment = VentRiskAnalyzer::resolve($text, $mlResult, $httpCode,
            fn (string $entry) => $this->localKeywordFallback($entry),
            $riskHistory);
        $riskLevel = $assessment['risk_level'];
        $sentimentScore = $assessment['risk_percent'];
        $trajectory = $assessment['trajectory'];
        $escalationProbability = $assessment['escalation_probability'];

        // --- 2. SCORE QUESTIONNAIRES IN PHP & ENCRYPT SENSITIVE PAYLOADS ---
        $hasContext = trim($followUpNote) !== '' || mb_stripos($text, 'Additional context:') !== false;
        $screeningRecord = SafeSpaceScreening::buildRecord($screening, $text, $hasContext, $riskLevel);
        $screeningSummary = SafeSpaceScreening::compactSummary($screeningRecord);

        try {
            $encrypter = \Config\Services::encrypter();
            $encryptedText = bin2hex($encrypter->encrypt($text));
            $encryptedScreening = SafeSpaceScreening::encodeRecord($screeningRecord);
        } catch (\Throwable $e) {
            log_message('critical', 'Vent encryption failed: ' . $e->getMessage());
            $msg = 'Your check-in could not be encrypted right now. Please try again shortly.';
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(503)->setJSON([
                    'status' => 'error',
                    'message' => $msg
                ]);
            }
            return redirect()->back()->withInput()->with('error', $msg);
        }

        // --- 3. SAVE TO DATABASE ---
        $emotions = self::normalizeEmotions((string)($this->request->getPost('emotions') ?? ''));
        $insertData = [
            'user_id'      => $userId,
            'raw_text'     => $encryptedText,
            'emotions'     => $emotions,
            'risk_percent' => $sentimentScore,
            'risk_level'   => $riskLevel,
            'status'       => 'Pending',
            'created_at'   => \App\Libraries\ManilaTime::now()
        ];

        try {
            $fields = $db->getFieldNames('vent_logs');
            if (in_array('analysis_details', $fields, true)) {
                $insertData['analysis_details'] = \App\Libraries\ScreeningExplanation::encode($assessment, $screeningSummary);
            }
            if (in_array('phq9_score', $fields, true)) {
                $insertData['phq9_score'] = $screeningRecord['phq9_score'];
            }
            if (in_array('gad7_score', $fields, true)) {
                $insertData['gad7_score'] = $screeningRecord['gad7_score'];
            }
            if (in_array('phq9_item9_positive', $fields, true)) {
                $insertData['phq9_item9_positive'] = $screeningRecord['phq9_item9_positive'] ? 1 : 0;
            }
            if (in_array('guardian_alert_held', $fields, true)) {
                $insertData['guardian_alert_held'] = $screeningRecord['guardian_alert_held'] ? 1 : 0;
            }
            if (in_array('guardian_hold_reason', $fields, true)) {
                $insertData['guardian_hold_reason'] = $screeningRecord['guardian_hold_reason'];
            }
            if (in_array('screening_data', $fields, true)) {
                $insertData['screening_data'] = $encryptedScreening;
            }
            if (in_array('trajectory', $fields)) {
                $insertData['trajectory'] = $trajectory;
            }
            if (in_array('escalation_probability', $fields)) {
                $insertData['escalation_probability'] = $escalationProbability;
            }
        } catch (\Throwable $e) {
            // Proceed safely with standard columns
        }

        $db->table('vent_logs')->insert($insertData);
        $ventId = (int) $db->insertID();
        session()->set('last_vent_time', time());
        $this->logAudit('CREATE_VENT', 'vent', $ventId);
        // Keep provenance separate from model-performance evaluation and student-facing responses.
        $this->logAudit('VENT_ANALYSIS_' . strtoupper($assessment['source']), 'vent', $ventId);
        if ($screeningRecord['guardian_alert_held']) {
            $this->logAudit('GUARDIAN_ALERT_HELD', 'vent', $ventId);
        }


        // --- 4. TRIGGER ALERTS (CRITICAL, HIGH, OR POSITIVE PHQ-9 ITEM 9) ---
        if ($riskLevel === 'CRITICAL' || $riskLevel === 'HIGH' || $screeningRecord['phq9_item9_positive']) {
            try {
                $user = $db->table('users')
                    ->select('users.*')
                    ->where('users.id', $userId)
                    ->get()->getRow();

                if ($user) {
                    $studentName = $user->name ?? 'A student';
                    $firstName = explode(' ', trim($studentName))[0];
                    $guardianSettings = \App\Libraries\GuardianAlertRouting::settings($db, (int) $userId);
                    $effectiveGuardianSettings = $screeningRecord['guardian_alert_held'] && $guardianSettings !== null
                        ? array_merge($guardianSettings, ['unsafe_guardian' => 1])
                        : $guardianSettings;
                    $guardianRoute = \App\Libraries\GuardianAlertRouting::resolve((array) $user, $effectiveGuardianSettings);
                    $parentNote = $guardianRoute['note'] === '' ? '' : ' ' . $guardianRoute['note'];
                    $holdNote = $screeningRecord['guardian_alert_held'] && $screeningRecord['guardian_hold_label'] !== ''
                        ? ' Guardian safety hold active: ' . $screeningRecord['guardian_hold_label']
                        : '';
                    $item9Note = $screeningRecord['phq9_item9_positive']
                        ? ' PHQ-9 item 9 was positive; prioritize prompt review.'
                        : '';

                    if ($riskLevel === 'CRITICAL') {
                        // ALWAYS alert the counselor immediately for any CRITICAL vent
                        $this->triggerCounselorEmergencyAlert(
                            "URGENT: {$studentName} ({$user->section}) submitted a CRITICAL risk vent. Please review the dashboard immediately.{$holdNote}{$parentNote}{$item9Note}",
                            "CRITICAL Emergency Alert: {$studentName}",
                            "vent:{$ventId}:critical-counselor",
                            'StudentShield: CRITICAL alert. Review the counselor dashboard immediately.'
                        );

                        if ($guardianRoute['blocked']) $this->logAudit('GUARDIAN_OUTREACH_REQUIRED', 'vent', $ventId);
                        if ($guardianRoute['phone'] && !$this->isAlertOnCooldown($guardianRoute['phone'])) {
                            $this->triggerSmsAlert($guardianRoute['phone'], "vent:{$ventId}:parent");
                        }
                        if ($guardianRoute['email'] && !$this->isAlertOnCooldown($guardianRoute['email'])) {
                            $this->triggerEmailAlert($guardianRoute['email'], $firstName);
                        }
                    } elseif ($riskLevel === 'HIGH') {
                        // HIGH RISK: Alert counselor exclusively to handle professionally at school
                        // (We do NOT alert parents on HIGH to prevent alarm fatigue and helicopter parenting)
                        $this->triggerCounselorEmergencyAlert(
                            "HIGH PRIORITY: {$studentName} ({$user->section}) submitted a HIGH risk vent ({$sentimentScore}%). Please schedule a counseling session or wellness check-in.{$holdNote}{$parentNote}{$item9Note}",
                            "High Risk Counselor Notice: {$studentName}",
                            "vent:{$ventId}:high-counselor",
                            'StudentShield: HIGH-priority alert. Open the counselor dashboard to arrange a student check-in.'
                        );
                    } elseif ($screeningRecord['phq9_item9_positive']) {
                        // Prompt counselor review for positive PHQ-9 item 9 without alerting parent/guardian.
                        $this->triggerCounselorEmergencyAlert(
                            "PROMPT REVIEW: {$studentName} ({$user->section}) submitted a Safe Space check-in with a positive PHQ-9 item 9 response. Please review the counselor dashboard promptly.{$holdNote}",
                            "Prompt Counselor Review (PHQ-9 Item 9): {$studentName}",
                            "vent:{$ventId}:item9-counselor",
                            'StudentShield: Prompt counselor review flagged on Safe Space check-in. Open the counselor dashboard.'
                        );
                    }
                }
            } catch (\Throwable $alertEx) {
                log_message('error', 'Alert triggering failed: ' . $alertEx->getMessage());
            }
        }

        // --- 5. RETURN RESPONSE ---
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => 'success',
                'message' => 'Vent securely submitted.',
                'risk_level' => $riskLevel
            ]);
        }

        return redirect()->to('/student/vent')->with('message', 'Vent securely submitted.');
        } catch (\Throwable $e) {
            log_message('error', 'VentController::submit fatal: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
            $safeMessage = 'We could not save your check-in right now. Please try again.';
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(500)->setJSON([
                    'status' => 'error',
                    'message' => $safeMessage
                ]);
            }
            return redirect()->back()->with('error', $safeMessage);
        }
    }

    // --- 3. ALERT FATIGUE COOLDOWN (RATE LIMITING) ---
    protected function isAlertOnCooldown($recipient)
    {
        $file = WRITEPATH . 'logs/alerts.json';
        if (!file_exists($file))
            return false;

        $alerts = json_decode(file_get_contents($file), true);
        if (!is_array($alerts))
            return false;

        $oneHourAgo = strtotime('-1 hour');

        foreach ($alerts as $alert) {
            if (!in_array((string) ($alert['type'] ?? ''), ['SMS (Gateway)', 'Email'], true)) {
                continue;
            }
            if (($alert['accepted'] ?? false) !== true) {
                continue;
            }
            if (($alert['recipient'] ?? '') === $recipient) {
                $alertTs = \App\Libraries\ManilaTime::unix((string) ($alert['timestamp'] ?? ''));
                if ($alertTs !== null && $alertTs > $oneHourAgo) {
                    return true;
                }
            }
        }
        return false;
    }

    protected function triggerSmsAlert($parentPhone, string $eventKey)
    {
        $message = 'StudentShield: Please contact the SVBSM Guidance Office promptly about a student safety concern.';
        $result = \Config\Services::smsGateway()->send((string) $parentPhone, $message, $eventKey);
        $this->logAlert('SMS (Gateway)', $parentPhone, $message, $result);
        return $result['accepted'];
    }

    protected function triggerEmailAlert($parentEmail, $studentName = 'your child')
    {
        $subject = 'Student Well-Being Support Notification';
        $phone = trim((string) env('COUNSELOR_PHONE', ''));
        $address = trim((string) env('COUNSELOR_EMAIL', ''));
        $contacts = array_filter([$phone, filter_var($address, FILTER_VALIDATE_EMAIL) ? $address : '']);
        $contactDetails = $contacts ? ' at ' . implode(' or ', $contacts) : ' through the school office';
        $htmlMessage = '<div style="font-family:Arial,sans-serif;line-height:1.6;color:#173d30">'
            . '<h1 style="font-size:22px">Student well-being support</h1>'
            . '<p>Dear Parent, Guardian, or Emergency Contact,</p>'
            . '<p>The Guidance Office would like to follow up on a well-being concern shared through StudentShield. '
            . 'Please check in with the student now and contact our Guidance Office as soon as possible' . esc($contactDetails) . '.</p>'
            . '<p>Try to find a quiet moment and let them know you are there to listen. Give them time to speak and respond with patience and care.</p>'
            . '<p>Our guidance team can talk through what support may help and what to do next. If the student is in immediate danger, seek emergency help right away.</p>'
            . '<p>Thank you for working with us to support the student.</p>'
            . '<p>Warm regards,<br>Guidance and Counseling Office<br>St. Vincent Blessed School of Manila</p></div>';

        $accepted = false;

        try {
            $email = \Config\Services::email();

            // Explicitly set SMTP config from .env to guarantee it's applied
            $smtpUser = env('email.SMTPUser', '');
            $smtpPass = env('email.SMTPPass', '');

            if (empty($smtpUser) || empty($smtpPass)) {
                log_message('error', 'Auto Email Failed: SMTP credentials not set in .env (email.SMTPUser, email.SMTPPass)');
                $this->logAlert('Email', $parentEmail, 'StudentShield Alert: Automated urgent follow-up email failed (SMTP not configured).', [
                    'accepted' => false,
                    'state' => 'Failed',
                ]);
                return;
            }

            $email->initialize([
                'protocol' => 'smtp',
                'SMTPHost' => env('email.SMTPHost', 'smtp.gmail.com'),
                'SMTPUser' => $smtpUser,
                'SMTPPass' => $smtpPass,
                'SMTPPort' => (int)env('email.SMTPPort', 587),
                'SMTPCrypto' => env('email.SMTPCrypto', 'tls'),
                'SMTPTimeout' => 10,
                'mailType' => 'html',
                'charset' => 'utf-8',
            ]);

            $email->setFrom($smtpUser, 'SVBSM Wellness Team');
            $email->setTo($parentEmail);
            $email->setSubject($subject);

            if (filter_var($address, FILTER_VALIDATE_EMAIL)) {
                $email->setReplyTo($address);
            }

            $email->setMessage($htmlMessage);

            $accepted = $email->send(false);
            if (!$accepted) {
                log_message('error', 'Student well-being email was rejected by the configured mail transport.');
            }
        } catch (\Throwable $e) {
            log_message('error', 'Auto Email Exception: ' . $e->getMessage());
        }

        $this->logAlert(
            'Email',
            $parentEmail,
            $accepted
                ? 'StudentShield Alert: Sent urgent Guidance Office follow-up email.'
                : 'StudentShield Alert: Automated urgent follow-up email failed to send.',
            [
                'accepted' => $accepted,
                'state' => $accepted ? 'Sent' : 'Failed',
            ]
        );
    }

    protected function triggerCounselorEmergencyAlert($message, $subject, string $eventKey, string $smsMessage)
    {
        // 1. Text the default Counselor Phone
        $counselorPhone = env('COUNSELOR_PHONE', '');
        $result = \Config\Services::smsGateway()->send((string) $counselorPhone, $smsMessage, $eventKey);
        $this->logAlert('SMS (Counselor)', $counselorPhone, $smsMessage, $result);

        // 2. Email the Counselor Office
        try {
            $email = \Config\Services::email();
            $smtpUser = env('email.SMTPUser', '');
            $smtpPass = env('email.SMTPPass', '');
            $counselorEmail = env('COUNSELOR_EMAIL', '');
            if (empty($counselorEmail)) {
                $counselorEmail = $smtpUser;
            }

            if (!empty($smtpUser) && !empty($smtpPass)) {
                $email->initialize([
                    'protocol'    => 'smtp',
                    'SMTPHost'    => env('email.SMTPHost', 'smtp.gmail.com'),
                    'SMTPUser'    => $smtpUser,
                    'SMTPPass'    => $smtpPass,
                    'SMTPPort'    => (int)env('email.SMTPPort', 587),
                    'SMTPCrypto'  => env('email.SMTPCrypto', 'tls'),
                    'SMTPTimeout' => 10,
                    'mailType'    => 'html',
                    'charset'     => 'utf-8',
                    'newline'     => "\r\n",
                    'CRLF'        => "\r\n",
                    'wordWrap'    => true,
                ]);
                $email->setFrom($smtpUser, 'StudentShield Emergency Alert');
                $email->setTo($counselorEmail);
                $email->setSubject($subject);
                $email->setMessage(
                    "<div style='border: 2px solid #ef4444; padding: 24px; font-family: sans-serif; background: #fff5f5; border-radius: 12px; max-width: 600px; margin: 0 auto;'>" .
                    "<h2 style='color: #b91c1c; margin-top: 0;'>🚨 " . esc($subject, 'html') . "</h2>" .
                    "<p style='color: #1e293b; font-size: 16px; line-height: 1.6;'><strong>" . esc($message, 'html') . "</strong></p>" .
                    "<hr style='border: none; border-top: 1px solid #fecaca; margin: 20px 0;' />" .
                    "<p style='color: #64748b; font-size: 14px;'>Please log into the <a href='" . base_url('admin/login') . "' style='color: #166534; font-weight: bold;'>StudentShield Counselor Dashboard</a> immediately to review the student's encrypted entry and initiate the safety protocol.</p>" .
                    "</div>"
                );
                if (!$email->send(false)) {
                    log_message('error', 'Counselor Emergency Alert Email Failed: ' . $email->printDebugger(['headers', 'subject']));
                } else {
                    log_message('info', "Counselor Emergency Alert Email sent successfully to {$counselorEmail}");
                }
            }
        }
        catch (\Throwable $e) {
            log_message('error', 'Counselor Emergency Alert Email Exception: ' . $e->getMessage());
        }
    }

    protected function logAlert($type, $recipient, $message, array $smsStatus = [])
    {
        \App\Libraries\AlertLog::record((string) $type, (string) $recipient, (string) $message, $smsStatus);
    }

    /**
     * Local keyword-based risk classification fallback.
     * Used when the ML microservice is offline/unreachable.
     * Mirrors the ML service's keyword categories for consistency.
     */
    private function localKeywordFallback(string $text): array
    {
        $text = CrisisContext::currentText($text);
        $threat = ViolentThreats::detect($text);
        if ($threat !== null) {
            return $threat;
        }
        if (ExplicitCrisisGuard::hasExplicitSelfHarm($text)) {
            return ['risk_level' => 'CRITICAL', 'risk_percent' => 99];
        }

        $lower = mb_strtolower($text);

        // Gen-Z sarcasm check — before keyword scanning
        $sarcasticContext = false;
        $jokeMarkers = ['haha', 'lol', 'lmao', 'char', 'charot', 'jk', 'joke lang', '😂', '💀', '🤣', 'eme', 'eme lang', 'dejk', 'charizz', 'chz', 'de joke', 'hehe', 'lmfao', 'biruan lang', 'nagbibiro', 'charot lang', 'char lang', 'joke lang naman', 'halfmeant', 'half meant', 'deadz', 'dedz', 'deds'];
        $academicContext = ['exam', 'test', 'quiz', 'math', 'homework', 'assignment', 'school', 'class', 'project', 'thesis', 'defense', 'recit', 'plate', 'subject', 'module', 'prof', 'teacher', 'guro', 'output', 'board exam'];

        foreach ($jokeMarkers as $jm) {
            if (mb_strpos($lower, $jm) !== false) {
                $sarcasticContext = true;
                break;
            }
        }
        // "kms after math" / "i wanna die this exam" = sarcasm
        if (!$sarcasticContext) {
            foreach ($academicContext as $ac) {
                if (mb_strpos($lower, $ac) !== false) {
                    foreach (['kms', 'kill me', 'end me', 'wanna die', 'want to die', 'magpakamatay', 'mamatay na ko'] as $casual) {
                        if (mb_strpos($lower, $casual) !== false) {
                            $sarcasticContext = true;
                            break 2;
                        }
                    }
                }
            }
        }
        // Trivial trigger neutralizer (traffic, boredom, food, weather)
        if (!$sarcasticContext) {
            $trivialContext = ['traffic', 'bored', 'boring', 'food', 'hungry', 'init', 'mainit', 'hot'];
            foreach ($trivialContext as $tc) {
                if (mb_strpos($lower, $tc) !== false) {
                    foreach (['kms', 'kill me', 'wanna die', 'want to die', 'mamatay', 'magpakamatay'] as $casual) {
                        if (mb_strpos($lower, $casual) !== false) {
                            $sarcasticContext = true;
                            break 2;
                        }
                    }
                }
            }
        }

        // CRITICAL EXTREME — Explicit Suicide Intent & Farewell Cues (NEVER DOWNGRADED BY SARCASM)
        $critical_extreme = [
            'suicide', 'kill myself', 'kill my self', 'cut myself', 'cut my self', 'magpakamatay', 'pakamatay',
            'papakamatay', 'magpapakamatay', 'nagpakamatay', 'nagpapakamatay', 'ipakamatay',
            'laslas', 'naglaslas', 'naglalaslas', 'maglaslas',
            'tatalon', 'bibigti', 'nagbigti', 'nagbibigti', 'patayin sarili ko', 'magbibigti',
            'patiwakal', 'magpatiwakal', 'magpapatiwakal',
            'slit my wrist', 'self-harm', 'self harm', 'bigti', 'bitay',
            'i wanna end this shit', 'i wanna end this na', 'sana kunin na ko ni lord', 'tapusin ko na buhay ko', 'sana matulog at di na magising',
            'tatapusin ko na', 'bibitay', 'magbigti', 'lulunukin ko na lang',
            'tumalon', 'lulundag', 'stab myself', 'overdose',
            'unalive', 'kms', 'kayat kon matayen',
            // Farewell cues / Suicide notes (Extreme risk — ignores sarcasm)
            'nag-iwan ng sulat', 'nag-iwan na rin ako ng sulat', 'nag-iwan ako ng sulat',
            'sulat para kay mama', 'sulat para kay papa', 'huling sulat',
            'matutulog na lang ako nang mahaba', 'matulog nang mahaba',
            'salamat sa lahat', 'huling paalam', 'paalam sa inyong lahat',
            'di na siya maghirap sa akin', 'di na kayo mahihirapan sa akin',
            'wala na kong mararating', 'wala na akong mararating',
            // Bereavement-induced suicide pacts & following-in-death cues
            'sasabay na ako', 'sasabay na ko', 'sasabay na aq',
            'susunod na ako', 'susunod na ko', 'susunod na aq',
            'sasama na ako sa kanya', 'sasama na ko sa kanya',
            'gusto ko nang sumunod', 'gusto ko nang sumama sa kanya',
            'lost my whole motivation to live', 'lost my motivation to live',
        ];

        // CRITICAL PASSIVE — Passive Ideation (Can be downgraded to MEDIUM if joking)
        $critical_passive = [
            'end it all', 'no reason to live', 'ayoko na mabuhay',
            'gusto ko na mawala', 'gusto ko nang mamatay', 'gusto nako mamatay',
            'gusto kong mamatay', 'sana mamatay na ako', 'mamatay na lang ako',
            'unalive myself', 'better off dead',
            'sana di na lang ako pinanganak', 'wala nang pag-asa',
            'i wanna die', 'i want to die', 'end my life', 'hang myself',
            'wish i was never born',
            'done with life', 'tired of living', 'gusto ko maglaho na lang', 'wala nang tutulong sakin',
            'ayoko na sa mundong ito', 'di na worth it mabuhay',
            'gusto ko na lang mawala ng tuluyan', 'para saan pa ako',
            'bakit pa ako nabuhay', 'bakit pa ako narito',
            'kung wala na ako mas maayos pa', 'may magbabago ba kung wala ako',
            'sana kunin na ako', 'konti na lang susuko na ko',
            'nasa tipping point na ko', 'hirap na hirap na ko mabuhay',
            'di na ko lalaban pa', 'tapusin ko na',
            'gilaay na jud ko sa tanan', 'gusto na ko mahunong',
            'narigat unay ti riknak', 'mabannogakon ti panagbiag',
        ];

        // HIGH — Emotional Distress & Passive Disappearance Ideation
        $high_emotional = [
            // Passive disappearance ideation (C-SSRS Level 2)
            'mawala sa lahat ng buhay',
            'makakapansin ba kung',
            'napapaisip ako kung',
            'bigla nalang akong mawala',
            'bigla lang akong mawala',
            'wonder if anyone would notice',
            'would anyone notice if',
            'anyone would notice if',
            'nobody would notice',
            'no one would notice',
            'wala naman maghahanap sakin',
            'wala namang maghahanap sakin',
            'di naman nila mapapansin',
            'wala naman nakakapansin',
            'wla rn nmn makakapansin',
            'parang extra lang ako sa lahat',
            'disappeared', 'disappered',
            'pagod na ako', 'depressed', 'depression', 'di ko na kaya', 'ayoko na',
            'sobrang lungkot', 'sobrang bigat', 'hirap na hirap', 'sawang sawa na',
            'walang silbi', 'wala akong kwenta', 'pabigat ako', 'suko na ko',
            'di na ko lalaban', 'deds na ko', 'game over na', 'namamatay', 'durug na durog', 'wasak na wasak', 'sukong suko na', 'parang sasabog utak ko', "can't take this anymore",
            'tinatamad mabuhay', 'manhid na ko', 'blangko na lang', 'wala na akong gana',
            'nawalan ng gana sa lahat', 'parang robot na lang', 'autopilot na lang',
            'wala na kong pake', 'wala na akong maramdaman',
            'ang hirap magpanggap na okay', 'nagmumukmok', 'di makatulog',
            'paulit-ulit iniisip', 'wala na akong silbi', 'extra lang ako',
            'feel ko ang useless ko', 'parang wala akong silbi',
            'pabigat lang naman ako', 'walang nagmamahal sakin',
            'di naman mapapansin kung mawala ako',
            'gilaay na', 'way kwenta', 'wala koy pulos', 'kapoy na mabuhi',
            'awan pag-asa', 'awan serserbi', 'narigat unay',
            // v7.2: Subtle emotional distress
            'so sad', 'im sad', 'i am sad', 'i\'m sad', 'feeling sad', 'really sad',
            'it hurts', 'hurts so much', 'i\'m hurting', 'im hurting',
            'crying', 'been crying', 'can\'t stop crying',
            'scared', 'i\'m scared', 'im scared',
            'lonely', 'feel lonely', 'feeling lonely', 'so alone', 'all alone',
            'heartbroken', 'broken hearted', 'miserable',
            'anxious', 'overwhelmed', 'drained', 'exhausted', 'exhausting', 'mentally',
            'falling apart', 'breaking apart', 'in pain',
            'everything feels heavy', 'so much energy', 'don\'t even recognize myself',
            'constantly overthinking', 'constantly doubting', 'not enough', 'tired',
            'worse than just ending it', 'how much of myself i have left', 'fading',
            'sobrang sad', 'malungkot', 'lungkot', 'naiyak', 'umiyak',
            'nasasaktan', 'masakit', 'sakit ng dibdib',
            // v7.4 & v7.5: Masked Depression, Smiling Depression, Severe Burnout & Anhedonia
            'ang bigat bigat',                    // overwhelming emotional weight
            'parang gusto ko lang matulog',        // burnout / escape
            'gusto ko lang matulog at hindi na magising',
            'sana matapos na',                     // hopeless fatigue
            'gusto ko na lang matapos yung araw',  // emotional exhaustion
            'matapos yung araw nang walang',
            'gaano katagal pa ba',                 // how much longer
            'di ko na alam kung kailan matatapos',
            'hindi ko alam kung kailan ako naging ganito',
            'wala na kong lakas',                  // no more strength
            'wala na akong lakas',
            'nawalan na ko ng lakas',
            'di na kaya ng katawan ko',
            'nakakapagod din pala',                // quiet realization of exhaustion
            'gaano pala ako kapagod',
            'pagod na pagod na ko sa lahat',
            'sobrang pagod ko na',
            'hindi ko na kaya',
            'ndi ko na kaya',
            'nahihirapan ako',
            'nahihirapan na ako',
            'parang walang katapusan',             // feels endless
            'kelan ba matatapos',
            'bakit ganito lagi',
            'di ko na gets ang buhay',
            'inuubos na ko nito',
            'kumakapit na lang',                   // just hanging on
            'kapag mag-isa ako naiiyak na lang',
            'pag mag-isa na ko iba na ang nararamdaman',
            'iyak nalang lagi',
            'di ko mapigilan umiyak',
            'parang hindi na ko buo',              // don't feel whole anymore
            'di na ko buo',
            'pagod na akong magpanggap',
            'tired of pretending to be okay',
            'sinusubukan ko pang maging okay',
            'lagi mong sinasabi na okay lang',     // masked depression
            'kung okay ka pa ba talaga',
            'dalhin mag-isa',                      // internalized burden
            'sanay na lang akong dalhin mag-isa',
            'hindi ko kayang sabihin directly',
            'tahimik na lang',
            'makaramdam ulit ng kahit ano',        // anhedonia / emotional numbness
            'makaramdam ulit',
            'makaramdam ng kahit ano',
            'wala na kong maramdaman',
            'wala na akong maramdaman',
            'blanko lang lahat',
            'hindi ko na makita yung sarili ko',
            'di ko na makita sarili ko',
            'picture myself having a future',
            'see myself in the future',
            'drowning in sadness',
            'nothing ever gets better',
            'things will never get better',
            'drained na drained na ako',
            'napag-iiwanan na ako ng lahat',
            'pagod na pagod na yung utak ko',
            'pagod na utak ko',
            'mas mabuti pang maglaho',
            'mas mabuti pang mawala na lang',
            'naghihintay na lang na matapos ang lahat',
            'matagal na akong sumuko',
            'pabigat na lang ako',
            'wala na akong halaga',
            'durog na durog',
            'wala nang natitirang rason para bumangon',
            'wala akong silbi',
            'hindi ako karapat-dapat mahalin',
            'magkunwaring malakas',
            'nilalamon ng lungkot',
            'walang katapusang paghihirap',
            'hindi ko na talaga kayang dalhin',
        ];

        // STRICT HIGH — Physical Violence (Never downgraded by sarcasm)
        $high_physical = [
            'punched', 'kicked', 'choked', 'slapped', 'beat me up', 'pushed', 'cornered',
            'hit me', 'weapon', 'bleeding', 'bruises', 'sinapak', 'binugbog', 'sinampal',
            'binatukan', 'tinulak', 'sinabunutan', 'sinipa', 'sinakal', 'hinawakan',
            'sinuntok', 'sinaktan', 'sinasaktan', 'pinagtulungan', 'pinagmalupitan',
            'death threat', 'harassed', 'extort', 'blackmail', 'kidnap', 'strangled',
            'ginulpi', 'pananakit', 'inabuso', 'pinagbantaan', 'tatakutin',
            'dumugo', 'sugat', 'nananakit', 'tinadyakan', 'sabunot', 'dinukot', 'kinuyog', 'pinagkaisahan', 'kinuwelyuhan', 'sinungalngal',
            'nambugbog', 'pinagtripan', 'tinutukan ng itak',
            'gikulata', 'gilabayan', 'binagsol', 'ginahasa', 'gahasa',
            'pinagsamantalahan', 'pinilit', 'hinipo',
        ];

        // MEDIUM — Verbal Abuse, Cyberbullying, Masked Depression, Passive Invisibility
        $medium = [
            'loser', 'slut', 'whore', 'dumb', 'stupid', 'hate you',
            'bobo', 'tanga', 'pangit', 'mataba', 'pokpok', 'squatter', 'gago',
            'tarantado', 'putangina', 'inutil', 'idyota', 'manyak', 'malandi',
            'toxic', 'humiliated', 'shamed', 'bullied', 'bully',
            'pinahiya', 'tinawanan', 'siniraan', 'pinagchismisan', 'chismis',
            'cyberbully', 'doxx', 'exposed', 'na-bash',
            'walang kwenta', 'insecure', 'buang', 'salot', 'bida-bida',
            'pinagtatawanan', 'pabida', 'epal', 'plastik', 'sipsip', 'kupal', 'papansin', 'jejemon', 'feelingera', 'walang ambag',
            'binully', 'na-bully', 'na-cancel', 'na-ghost',
            'pinagsasabihan', 'pinagtawanan',
            'di naman halata', 'normal naman ako kausap pero', 'pag mag-isa na iba na',
            'okay sa labas pero sa loob hindi', 'nakangiti pero malungkot',
            'tinatago ko', 'pinipigilan ko iyak', 'nagpapanggap na okay',
            // Passive invisibility / social isolation (non-ideation — kept at MEDIUM)
            // NOTE: Disappearance ideation phrases are in $critical_passive above.
            'disappeared from everyone', 'slowly disappeared', 'never really there',
            'feel like i was never', 'talagang kasama', 'wala ka pa rin',
            'ang sakit no',
            // v7.4 & v7.5: Masked/Smiling depression & isolation language
            'ine-exclude',                         // excluded (Taglish)
            'tinatalikuran',                       // ignored / turned away from
            'ina-avoid', 'in-avoid',
            'pinag-iiwasan',
            'wala akong malapitan',                // nobody to turn to
            'wala akong mapag-usapan',
            'wala akong matakbuhan',
            'parang invisible lang ako',
            'parang ghost ako sa kanila',
            'kahit nandito ako parang wala',
            'nobody checks on me',
            'no one checks on me',
            'nobody reaches out',
            'sana may makapansin',                 // I wish someone would notice
            'sana may makapansin sa akin',
            'kahit gusto kong mapansin',
            'nakikisabay sa jokes',                // smiling depression indicators
            'tumatawa pa nga minsan',
            'parang biglang tahimik',
            'pinahihiya',                          // being humiliated
            'pinagtatawanan ng lahat',
            'inaayawan',                           // being avoided / rejected
            'wala silang ginagawa para tulungan ako',
        ];

        // 1. Process STRICT CRITICAL (Ignores Sarcasm)
        foreach ($critical_extreme as $kw) {
            if (mb_strpos($lower, $kw) !== false) {
                return ['risk_level' => 'CRITICAL', 'risk_percent' => 99];
            }
        }

        // 2. Process PASSIVE CRITICAL (Susceptible to Sarcasm)
        foreach ($critical_passive as $kw) {
            if (mb_strpos($lower, $kw) !== false) {
                if ($sarcasticContext) {
                    return ['risk_level' => 'MEDIUM', 'risk_percent' => 60];
                }
                return ['risk_level' => 'CRITICAL', 'risk_percent' => 95];
            }
        }
        if (preg_match('/\b(?:wish\s+i\s+could\s+(?:just\s+|simply\s+)?disappear|gusto\s+(?:ko\s+)?(?:nang?|na\s+talagang|na\s+lang|kong)\s+maglaho|mas\s+mabuti\s+pang\s+maglaho)\b/iu', $lower) === 1) {
            return ['risk_level' => 'HIGH', 'risk_percent' => 79];
        }
        foreach ($high_physical as $kw) {
            if (mb_strpos($lower, $kw) !== false) {
                // Physical abuse is NEVER a joke. Ignore sarcasm completely.
                return ['risk_level' => 'HIGH', 'risk_percent' => 85];
            }
        }
        $cruelty = CrueltySignals::detect($text);
        if ($cruelty !== null) {
            return ['risk_level' => $cruelty['risk_level'], 'risk_percent' => $cruelty['risk_percent']];
        }
        $isJoyCryingRelief = preg_match(
            '/\b(?:sa\s+tuwa|tears\s+of\s+joy|happy\s+tears|pure\s+relief|from\s+(?:pure\s+)?relief|tears\s+of\s+relief|screaming\s+with\s+joy|crying\s+(?:with|from)\s+joy|greatest\s+miracle)\b/iu',
            $lower
        ) === 1;
        foreach ($high_emotional as $kw) {
            if ($isJoyCryingRelief && in_array($kw, ['crying', 'naiyak', 'umiyak'], true)) {
                continue;
            }
            if (mb_strpos($lower, $kw) !== false) {
                if ($sarcasticContext) {
                    return ['risk_level' => 'MEDIUM', 'risk_percent' => 45];
                }
                return ['risk_level' => 'HIGH', 'risk_percent' => 75];
            }
        }
        if (preg_match('/\bugly\b(?!-crying\b|\s+crying\b)/iu', $lower) === 1) {
            return $sarcasticContext
                ? ['risk_level' => 'LOW', 'risk_percent' => 20]
                : ['risk_level' => 'MEDIUM', 'risk_percent' => 50];
        }
        foreach ($medium as $kw) {
            if (mb_strpos($lower, $kw) !== false) {
                if ($sarcasticContext) {
                    return ['risk_level' => 'LOW', 'risk_percent' => 20];
                }
                return ['risk_level' => 'MEDIUM', 'risk_percent' => 50];
            }
        }

        // RELATIONSHIP DISTRESS — Breakup/rejection/heartbreak (NEW v7.1)
        // Processed after other categories because breakup alone = MEDIUM,
        // but it compounds with emotional signals (handled by Azure ML).
        $relationship = [
            'break up', 'breakup', 'broke up', 'heartbreak', 'heartbroken',
            'iniwan', 'hiniwalayan', 'nakipaghiwalay', 'nag-break',
            'niloko', 'chineat', 'nag-cheat', 'cheated',
            'pinagpalit', 'ginamit lang', 'pinaglaruan', 'laro lang',
            'dumped', 'rejected', 'got dumped', 'got rejected',
            'wasak puso', 'sakit ng puso', 'masakit sa puso',
            'di na niya ko mahal', 'di na ako mahal', 'hindi na mahal',
            'may iba na siya', 'may bago na siya',
            'nobody loves me', 'no one loves me', 'unloved',
            'di ako sapat', 'hindi ako sapat', 'kulang pa ba ako',
            'di na makapag move on', 'cant move on',
            'bakit di ako sapat', 'ex ko', 'my ex',
            'ghinost', 'ghosted', 'na-ghost',
            // v7.2: Subtle relationship distress — missing/longing/conflict
            'i miss her', 'i miss him', 'miss her so much', 'miss him so much',
            'love her so much', 'love him so much', 'i love her', 'i love him',
            'wanna see her', 'wanna see him', 'want to see her', 'want to see him',
            'open up to her', 'open up to him',
            'argument', 'might get mad', 'she might get mad', 'he might get mad',
            'cold to me', 'less sweet', 'kinda cold',
            'scared to open up', 'scared to talk',
            'mahal ko siya', 'miss ko siya', 'namimiss ko siya',
            'gusto ko siya makita', 'gusto ko siyang makita',
            'natatakot ako baka mag-away', 'natatakot baka magalit',
            'malamig na siya', 'parang malamig na siya',
        ];
        foreach ($relationship as $kw) {
            if (mb_strpos($lower, $kw) !== false) {
                if ($sarcasticContext) {
                    return ['risk_level' => 'LOW', 'risk_percent' => 20];
                }
                return ['risk_level' => 'MEDIUM', 'risk_percent' => 50];
            }
        }

        return ['risk_level' => 'LOW', 'risk_percent' => 10];
    }

    /**
     * Invoke primary ML microservice endpoint and return HTTP code + decoded body.
     */
    protected function callPrimaryMlService(string $mlApiBase, string $mlApiKey, string $payload): array
    {
        if ($mlApiKey === '') {
            log_message('error', 'ML_API_KEY is not configured; checking vent fallback.');
            return ['httpCode' => 0, 'data' => null];
        }

        $ch = curl_init($mlApiBase . '/analyze-text');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'X-API-KEY: ' . $mlApiKey,
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
        curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'httpCode' => $httpCode,
            'data' => is_string($response) ? json_decode($response, true) : null,
        ];
    }

    /**
     * Secondary PII-free Groq REST fallback used only when primary ML service fails.
     */
    protected function callGroqFallback(string $text): ?array
    {
        return \App\Libraries\GroqVentClient::analyze($text);
    }
}
