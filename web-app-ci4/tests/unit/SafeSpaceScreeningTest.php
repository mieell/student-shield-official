<?php

namespace Tests\Unit;

use App\Controllers\AdminController;
use App\Controllers\VentController;
use App\Libraries\AlertLog;
use App\Libraries\SafeSpaceScreening;
use App\Libraries\ScreeningExplanation;
use App\Libraries\SmsGateway;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Config\Services;

final class SafeSpaceScreeningTest extends CIUnitTestCase
{
    private $memDb;
    private array $connections;
    private array $savedEnv = [];
    private SmsGateway $gateway;
    private ?string $priorAlertsBackup = null;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['url', 'form']);

        $alertFile = AlertLog::path();
        $this->priorAlertsBackup = is_file($alertFile) ? (string) file_get_contents($alertFile) : null;
        @unlink($alertFile);

        foreach ([
            'ML_API_KEY' => 'synthetic-ml-key',
            'app.baseURL' => 'http://test-' . bin2hex(random_bytes(8)) . '.invalid/',
            'email.SMTPUser' => '',
            'email.SMTPPass' => '',
            'COUNSELOR_PHONE' => '09171234567',
            'COUNSELOR_EMAIL' => '',
            'SMS_ENABLED' => 'true',
            'IPROG_SMS_API_TOKEN' => 'synthetic-sms-token',
        ] as $key => $value) {
            $this->savedEnv[$key] = [$_ENV[$key] ?? null, $_SERVER[$key] ?? null, getenv($key)];
            $_ENV[$key] = $_SERVER[$key] = $value;
            putenv("$key=$value");
        }

        $this->memDb = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => true], false);
        $property = new \ReflectionProperty(Database::class, 'instances');
        $this->connections = $property->getValue();
        $property->setValue(null, ['tests' => $this->memDb]);

        $this->memDb->query('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, student_id TEXT, role_id INTEGER DEFAULT 0, registration_status TEXT DEFAULT \'approved\', is_locked INTEGER DEFAULT 0, parent_phone TEXT, parent_email TEXT, section TEXT, grade_level TEXT, adviser_name TEXT)');
        $this->memDb->query('CREATE TABLE guardian_consents (user_id INTEGER PRIMARY KEY, verified_by INTEGER, phone TEXT, verified_name TEXT, token_hash TEXT, notice TEXT, requested_at TEXT, expires_at TEXT, sms_state TEXT, response TEXT, guardian_name TEXT, responded_at TEXT)');
        $this->memDb->query('CREATE TABLE guardian_alert_routes (user_id INTEGER PRIMARY KEY, unsafe_guardian INTEGER DEFAULT 0, alternate_name TEXT, alternate_phone TEXT, alternate_email TEXT, verified_by INTEGER, verified_at TEXT, updated_at TEXT)');
        $this->memDb->query('CREATE TABLE audit_logs (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, legacy_user_id INTEGER, action TEXT, entity_type TEXT, entity_id INTEGER, ip_address TEXT, user_agent TEXT, created_at TEXT)');
        $this->memDb->query('CREATE TABLE vent_logs (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, raw_text TEXT, emotions TEXT, analysis_details TEXT, phq9_score INTEGER NULL, gad7_score INTEGER NULL, phq9_item9_positive INTEGER DEFAULT 0, guardian_alert_held INTEGER DEFAULT 0, guardian_hold_reason TEXT NULL, screening_data TEXT NULL, risk_percent REAL, risk_level TEXT, trajectory TEXT DEFAULT \'INSUFFICIENT_DATA\', escalation_probability REAL DEFAULT 0, status TEXT DEFAULT \'Pending\', created_at TEXT, updated_at TEXT, deleted_at TEXT)');

        $this->memDb->table('users')->insert([
            'id' => 10,
            'name' => 'Student Fictional Alpha',
            'student_id' => '2026-0010',
            'role_id' => 0,
            'parent_phone' => '09181234567',
            'parent_email' => 'parent.alpha@example.test',
            'section' => '7-Peace',
            'grade_level' => '7',
            'adviser_name' => 'Ms. Santos',
        ]);

        Services::resetSingle('encrypter');
        $encConfig = new \Config\Encryption();
        $encConfig->key = random_bytes(32);
        \CodeIgniter\Config\Factories::injectMock('config', 'Encryption', $encConfig);

        $this->gateway = new class extends SmsGateway {
            public array $payloads = [];
            protected function request(array $payload): array
            {
                $this->payloads[] = $payload;
                return ['status' => 200, 'body' => json_encode(['status' => 200, 'message_id' => 'sms-test-' . count($this->payloads)])];
            }
        };
        Services::injectMock('smsGateway', $this->gateway);
    }

    protected function tearDown(): void
    {
        foreach ($this->savedEnv as $key => [$env, $server, $process]) {
            unset($_ENV[$key], $_SERVER[$key]);
            if ($env !== null) $_ENV[$key] = $env;
            if ($server !== null) $_SERVER[$key] = $server;
            putenv($process === false ? $key : "$key=$process");
        }
        $property = new \ReflectionProperty(Database::class, 'instances');
        $property->setValue(null, $this->connections);
        \CodeIgniter\Config\Factories::reset('config');
        Services::resetSingle('encrypter');
        Services::resetSingle('smsGateway');

        $alertFile = AlertLog::path();
        if ($this->priorAlertsBackup !== null) {
            file_put_contents($alertFile, $this->priorAlertsBackup);
        } else {
            @unlink($alertFile);
        }
        session()->destroy();
        parent::tearDown();
    }

    private function buildController(string $riskLevel = 'LOW', float $riskScore = 15.0): VentController
    {
        return new class($riskLevel, $riskScore) extends VentController {
            public int $mlCalls = 0;
            public array $auditEvents = [];
            public array $counselorAlerts = [];
            public array $alertLogEntries = [];

            public function __construct(private string $mockRiskLevel, private float $mockRiskScore)
            {
            }

            protected function callPrimaryMlService(string $mlApiBase, string $mlApiKey, string $payload): array
            {
                $this->mlCalls++;
                return [
                    'httpCode' => 200,
                    'data' => [
                        'risk_level' => $this->mockRiskLevel,
                        'risk_score' => $this->mockRiskScore,
                        'reasoning' => 'Fictional mocked ML screening result.',
                        'source' => 'model',
                    ],
                ];
            }

            protected function logAudit(string $action, string $entityType, int $entityId): void
            {
                $this->auditEvents[] = ['action' => $action, 'entity_type' => $entityType, 'entity_id' => $entityId];
            }

            protected function isAlertOnCooldown($recipient)
            {
                return false;
            }

            protected function logAlert($type, $recipient, $message, array $smsStatus = [])
            {
                $this->alertLogEntries[] = ['type' => $type, 'recipient' => $recipient, 'message' => $message];
            }

            protected function triggerCounselorEmergencyAlert($message, $subject, string $eventKey, string $smsMessage)
            {
                $this->counselorAlerts[] = [
                    'message' => $message,
                    'subject' => $subject,
                    'eventKey' => $eventKey,
                    'smsMessage' => $smsMessage,
                ];
                parent::triggerCounselorEmergencyAlert($message, $subject, $eventKey, $smsMessage);
            }
        };
    }

    private function submitPost($controller, array $post, bool $ajax = true)
    {
        Services::resetSingle('response');
        $config = new \Config\App();
        $config->proxyIPs = [];
        service('superglobals')->setPostArray($post);
        service('superglobals')->setServer('REMOTE_ADDR', '192.0.2.42');
        $request = new \CodeIgniter\HTTP\IncomingRequest(
            $config,
            new \CodeIgniter\HTTP\SiteURI($config, 'student/vent/submit'),
            null,
            new \CodeIgniter\HTTP\UserAgent()
        );
        $request->setMethod('POST');
        if ($ajax) {
            $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        }
        Services::injectMock('request', $request);
        $controller->initController($request, Services::response(), Services::logger());
        return $controller->submit();
    }

    public function testIncompleteAndInvalidScreeningFormsAreRejectedWithoutCallingMlOrSms(): void
    {
        session()->set(['isLoggedIn' => true, 'role' => 0, 'user_id' => 10]);

        $cases = [
            'missing consent' => [
                'vent_text' => 'Overwhelmed with schoolwork.',
                'phq9' => array_fill(1, 9, '1'),
                'gad7' => array_fill(1, 7, '1'),
            ],
            'missing phq9 item 9' => [
                'vent_text' => 'Overwhelmed with schoolwork.',
                'screening_consent' => '1',
                'phq9' => array_fill(1, 8, '1'),
                'gad7' => array_fill(1, 7, '1'),
            ],
            'out-of-range gad7 score' => [
                'vent_text' => 'Overwhelmed with schoolwork.',
                'screening_consent' => '1',
                'phq9' => array_fill(1, 9, '1'),
                'gad7' => [1 => '0', 2 => '1', 3 => '2', 4 => '4', 5 => '0', 6 => '1', 7 => '0'],
            ],
        ];

        foreach ($cases as $label => $payload) {
            session()->remove('last_vent_time');
            $controller = $this->buildController('LOW', 15.0);
            $res = $this->submitPost($controller, $payload, true);
            $json = json_decode((string) $res->getBody(), true);

            self::assertSame(422, $res->getStatusCode(), "Expected HTTP 422 for {$label}");
            self::assertSame('error', $json['status'] ?? null, "Expected error status for {$label}");
            self::assertSame(0, $controller->mlCalls, "ML must not run when {$label}");
            self::assertCount(0, $this->gateway->payloads, "SMS must not send when {$label}");
            self::assertNull(session()->get('last_vent_time'), "Cooldown must not lock student draft on {$label}");
        }

        // Non-AJAX validation failure must preserve draft inputs via redirect withInput().
        session()->remove('last_vent_time');
        $nonAjaxController = $this->buildController('LOW', 15.0);
        $redirectRes = $this->submitPost($nonAjaxController, [
            'vent_text' => 'Saved draft paragraph.',
            'screening_consent' => '1',
            'phq9' => [1 => '2'],
        ], false);
        self::assertSame(302, $redirectRes->getStatusCode());
        self::assertSame(0, $this->memDb->table('vent_logs')->countAllResults());
    }

    public function testOlderVentsWithoutQuestionnaireAnswersSummarizeAsNotCompleted(): void
    {
        $encrypter = Services::encrypter();
        $this->memDb->table('vent_logs')->insert([
            'user_id' => 10,
            'raw_text' => bin2hex($encrypter->encrypt('Legacy vent from before questionnaires.')),
            'emotions' => 'Sad',
            'analysis_details' => ScreeningExplanation::encode(['source' => 'model', 'reasoning' => 'Legacy explanation.']),
            'phq9_score' => null,
            'gad7_score' => null,
            'phq9_item9_positive' => 0,
            'guardian_alert_held' => 0,
            'guardian_hold_reason' => null,
            'screening_data' => null,
            'risk_percent' => 45,
            'risk_level' => 'MEDIUM',
            'status' => 'Pending',
            'created_at' => '2026-10-01 09:00:00',
        ]);

        session()->set(['isLoggedIn' => true, 'role' => 1, 'user_id' => 1]);
        $admin = new AdminController();
        Services::resetSingle('response');
        $config = new \Config\App();
        $req = new \CodeIgniter\HTTP\IncomingRequest($config, new \CodeIgniter\HTTP\SiteURI($config, 'admin/api/vents'), null, new \CodeIgniter\HTTP\UserAgent());
        $req->setMethod('GET');
        Services::injectMock('request', $req);
        $admin->initController($req, Services::response(), Services::logger());

        $rows = json_decode((string) $admin->fetchVents()->getBody(), true);
        self::assertCount(1, $rows);
        self::assertFalse($rows[0]['screening']['completed']);
        self::assertNull($rows[0]['screening']['phq9_score']);
        self::assertNull($rows[0]['screening']['gad7_score']);
        self::assertFalse($rows[0]['screening']['phq9_item9_positive']);
        self::assertArrayNotHasKey('screening_data', $rows[0]);
        self::assertArrayNotHasKey('analysis_details', $rows[0]);

        $js = (string) file_get_contents(dirname(__DIR__, 2) . '/public/js/screening-explanation.js');
        self::assertStringContainsString('Not completed', $js);
    }

    public function testPositiveItem9FlagsPromptCounselorReviewWithoutChangingVentScoreOrSmsTrigger(): void
    {
        session()->set(['isLoggedIn' => true, 'role' => 0, 'user_id' => 10]);
        $controller = $this->buildController('LOW', 12.0);

        $ventText = 'Feeling tired after rehearsals today.';
        $phq9 = [1 => '1', 2 => '2', 3 => '1', 4 => '2', 5 => '0', 6 => '1', 7 => '1', 8 => '0', 9 => '2'];
        $gad7 = [1 => '2', 2 => '1', 3 => '1', 4 => '0', 5 => '1', 6 => '0', 7 => '1'];

        $res = $this->submitPost($controller, [
            'vent_text' => $ventText,
            'follow_up_note' => 'Just need rest.',
            'screening_consent' => '1',
            'phq9' => $phq9,
            'gad7' => $gad7,
        ]);

        $json = json_decode((string) $res->getBody(), true);
        self::assertSame(200, $res->getStatusCode());
        self::assertSame('LOW', $json['risk_level']);
        self::assertSame(1, $controller->mlCalls, 'Must make exactly one analysis call per vent');

        $row = $this->memDb->table('vent_logs')->get()->getRowArray();
        self::assertSame('LOW', $row['risk_level']);
        self::assertSame(12.0, (float) $row['risk_percent']);
        self::assertSame(10, (int) $row['phq9_score']);
        self::assertSame(6, (int) $row['gad7_score']);
        self::assertSame(1, (int) $row['phq9_item9_positive']);

        // Counselor receives prompt review alert, guardian does NOT receive SMS or email.
        self::assertCount(1, $controller->counselorAlerts);
        self::assertSame('vent:' . $row['id'] . ':item9-counselor', $controller->counselorAlerts[0]['eventKey']);
        self::assertSame(['639171234567'], array_column($this->gateway->payloads, 'phone_number'));

        // Privacy: neither SMS payloads nor alert logs contain vent text or PHQ-9 answers.
        $serialized = json_encode([$this->gateway->payloads, $controller->alertLogEntries]);
        self::assertStringNotContainsString($ventText, $serialized);
        self::assertStringNotContainsString('Just need rest', $serialized);
    }

    public function testOrdinaryFamilyConflictPreservesAutomaticGuardianSmsForCriticalVent(): void
    {
        session()->set(['isLoggedIn' => true, 'role' => 0, 'user_id' => 10]);
        $controller = $this->buildController('CRITICAL', 94.0);

        $res = $this->submitPost($controller, [
            'vent_text' => 'Nag-away kami ni mama kanina at pinagalitan niya ako sa grades, ayoko na mabuhay.',
            'screening_consent' => '1',
            'phq9' => array_fill(1, 9, '2'),
            'gad7' => array_fill(1, 7, '2'),
            'guardian_contact_unsafe' => 'no',
        ]);

        self::assertSame(200, $res->getStatusCode());
        $row = $this->memDb->table('vent_logs')->get()->getRowArray();
        self::assertSame(0, (int) $row['guardian_alert_held']);
        self::assertNull($row['guardian_hold_reason']);

        // Counselor + eligible registered parent both get SMS.
        self::assertSame(['639171234567', '639181234567'], array_column($this->gateway->payloads, 'phone_number'));
    }

    public function testUnsafeGuardianAnswerHoldsParentSmsWhileKeepingUrgentCounselorAlert(): void
    {
        session()->set(['isLoggedIn' => true, 'role' => 0, 'user_id' => 10]);
        $controller = $this->buildController('CRITICAL', 96.0);

        $secretVent = 'I do not feel safe anymore and might hurt myself tonight.';
        $res = $this->submitPost($controller, [
            'vent_text' => $secretVent,
            'screening_consent' => '1',
            'phq9' => array_fill(1, 9, '3'),
            'gad7' => array_fill(1, 7, '3'),
            'guardian_contact_unsafe' => 'yes',
        ]);

        self::assertSame(200, $res->getStatusCode());
        $row = $this->memDb->table('vent_logs')->get()->getRowArray();
        self::assertSame(1, (int) $row['guardian_alert_held']);
        self::assertSame(SafeSpaceScreening::HOLD_STUDENT_REPORTED, $row['guardian_hold_reason']);

        // Urgent counselor alert runs automatically, while parent SMS is suppressed.
        self::assertCount(1, $controller->counselorAlerts);
        self::assertSame(['639171234567'], array_column($this->gateway->payloads, 'phone_number'));

        $actions = array_column($controller->auditEvents, 'action');
        self::assertContains('GUARDIAN_ALERT_HELD', $actions);
        self::assertContains('GUARDIAN_OUTREACH_REQUIRED', $actions);

        $serialized = json_encode([$this->gateway->payloads, $controller->alertLogEntries, $controller->auditEvents]);
        self::assertStringNotContainsString($secretVent, $serialized);
    }

    public function testExplicitGuardianHarmInTextTriggersHoldAndUsesApprovedAlternateWhenConfigured(): void
    {
        session()->set(['isLoggedIn' => true, 'role' => 0, 'user_id' => 10]);

        // Case A: no alternate contact configured -> held completely even though student left dropdown at 'no'.
        $controllerNoAlt = $this->buildController('CRITICAL', 95.0);
        $this->submitPost($controllerNoAlt, [
            'vent_text' => 'Pag nalaman ni papa bubugbugin niya ako, gusto ko nang mamatay.',
            'screening_consent' => '1',
            'phq9' => array_fill(1, 9, '2'),
            'gad7' => array_fill(1, 7, '2'),
            'guardian_contact_unsafe' => 'no',
        ]);

        $rowA = $this->memDb->table('vent_logs')->orderBy('id', 'DESC')->get()->getRowArray();
        self::assertSame(1, (int) $rowA['guardian_alert_held']);
        self::assertSame(SafeSpaceScreening::HOLD_HARM_DESCRIBED, $rowA['guardian_hold_reason']);
        self::assertSame(['639171234567'], array_column($this->gateway->payloads, 'phone_number'));

        // Case B: approved school alternate contact configured -> counselor + approved alternate receive SMS; parent never contacted.
        $this->gateway->payloads = [];
        session()->remove('last_vent_time');
        $this->memDb->table('guardian_alert_routes')->insert([
            'user_id' => 10,
            'unsafe_guardian' => 0,
            'alternate_name' => 'School-Approved Aunt',
            'alternate_phone' => '09195550199',
            'alternate_email' => 'aunt.approved@example.test',
            'verified_by' => 1,
            'verified_at' => '2026-12-01 08:00:00',
        ]);

        $controllerWithAlt = $this->buildController('CRITICAL', 95.0);
        $this->submitPost($controllerWithAlt, [
            'vent_text' => 'Please do not call my dad or he will beat me tonight.',
            'screening_consent' => '1',
            'phq9' => array_fill(1, 9, '2'),
            'gad7' => array_fill(1, 7, '2'),
            'guardian_contact_unsafe' => 'skip',
        ]);

        self::assertSame(['639171234567', '639195550199'], array_column($this->gateway->payloads, 'phone_number'));
    }

    public function testStudentVentFormRendersConsentCheckInOptionalSafetyAndUrgentSupport(): void
    {
        session()->set(['isLoggedIn' => true, 'role' => 0, 'user_id' => 10]);
        $html = view('vent_form');

        self::assertStringContainsString('Brief Wellness Check-In', $html);
        self::assertStringContainsString('name="screening_consent"', $html);
        self::assertStringContainsString('name="guardian_contact_unsafe"', $html);
        self::assertStringContainsString('tel:1553', $html);
        self::assertStringContainsString('Need urgent support', $html);

        $headsUpText = 'A 16-question check-in is required before you can submit your vent.';
        $headsUpPos = strpos($html, $headsUpText);
        $textareaPos = strpos($html, 'id="vent_text"');
        self::assertNotFalse($headsUpPos);
        self::assertNotFalse($textareaPos);
        self::assertLessThan($textareaPos, $headsUpPos);

        self::assertStringContainsString('Step 1 of 2 · PHQ-9', $html);
        self::assertStringContainsString('Step 2 of 2 · GAD-7', $html);
        self::assertStringContainsString('id="screeningStep1"', $html);
        self::assertStringContainsString('id="screeningStep2" data-screening-step="2" hidden', $html);
        self::assertStringContainsString('id="screeningNextBtn"', $html);
        self::assertStringContainsString('id="screeningBackBtn"', $html);

        for ($i = 1; $i <= 9; $i++) {
            self::assertStringContainsString('name="phq9[' . $i . ']"', $html);
        }
        for ($i = 1; $i <= 7; $i++) {
            self::assertStringContainsString('name="gad7[' . $i . ']"', $html);
        }
    }
}
