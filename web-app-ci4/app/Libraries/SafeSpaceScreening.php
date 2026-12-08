<?php

namespace App\Libraries;

/**
 * Safe Space PHQ-9 / GAD-7 handling.
 *
 * Scoring is pure PHP (no analysis call). Questionnaire totals are stored beside the vent and are
 * never fed into the vent risk score or the guardian SMS trigger.
 *
 * DEPENDENCY: QUESTIONNAIRE_APPROVED stays false until the school supplies its approved PHQ-9 and
 * GAD-7 versions. Replace the wording below with the approved text and bump QUESTIONNAIRE_VERSION.
 */
final class SafeSpaceScreening
{
    public const QUESTIONNAIRE_VERSION = 'phq9-gad7-standard-en-v1';
    public const QUESTIONNAIRE_APPROVED = false;

    public const OPTIONS = [
        0 => 'Not at all',
        1 => 'Several days',
        2 => 'More than half the days',
        3 => 'Nearly every day',
    ];

    public const PHQ9_ITEMS = [
        1 => 'Little interest or pleasure in doing things',
        2 => 'Feeling down, depressed, or hopeless',
        3 => 'Trouble falling or staying asleep, or sleeping too much',
        4 => 'Feeling tired or having little energy',
        5 => 'Poor appetite or overeating',
        6 => 'Feeling bad about yourself — or that you are a failure or have let yourself or your family down',
        7 => 'Trouble concentrating on things, such as reading the newspaper or watching television',
        8 => 'Moving or speaking so slowly that other people could have noticed? Or the opposite — being so fidgety or restless that you have been moving around a lot more than usual',
        9 => 'Thoughts that you would be better off dead, or of hurting yourself in some way',
    ];

    public const GAD7_ITEMS = [
        1 => 'Feeling nervous, anxious, or on edge',
        2 => 'Not being able to stop or control worrying',
        3 => 'Worrying too much about different things',
        4 => 'Trouble relaxing',
        5 => 'Being so restless that it is hard to sit still',
        6 => 'Becoming easily annoyed or irritable',
        7 => 'Feeling afraid, as if something awful might happen',
    ];

    public const GUARDIAN_ANSWERS = ['yes', 'no', 'skip'];

    public const HOLD_STUDENT_REPORTED = 'student_reported_unsafe';
    public const HOLD_HARM_DESCRIBED = 'harm_or_retaliation_described';

    /**
     * Validate consent and all 16 scored answers plus the optional guardian-safety answer.
     *
     * @return array{ok: bool, message: string, phq9: array<int,int>, gad7: array<int,int>, guardian_answer: ?string}
     */
    public static function parse(array $post): array
    {
        $result = ['ok' => false, 'message' => '', 'phq9' => [], 'gad7' => [], 'guardian_answer' => null];

        $guardian = $post['guardian_contact_unsafe'] ?? null;
        if ($guardian !== null && $guardian !== '') {
            if (!is_string($guardian) || !in_array($guardian, self::GUARDIAN_ANSWERS, true)) {
                $result['message'] = 'Please choose Yes, No, or Prefer not to say for the optional safety question.';
                return $result;
            }
            $result['guardian_answer'] = $guardian;
        }

        if (($post['screening_consent'] ?? null) !== '1') {
            $result['message'] = 'Please agree to answer the check-in questions before sending. Your message is saved on this page while you decide.';
            return $result;
        }

        foreach (['phq9' => self::PHQ9_ITEMS, 'gad7' => self::GAD7_ITEMS] as $key => $items) {
            $given = $post[$key] ?? null;
            if (!is_array($given)) {
                $result['message'] = 'Please answer all 16 check-in questions before sending.';
                return $result;
            }
            foreach ($items as $number => $_label) {
                $value = $given[$number] ?? null;
                if (!is_string($value) || !preg_match('/\A[0-3]\z/', $value)) {
                    $result['message'] = 'Please answer all 16 check-in questions before sending.';
                    return $result;
                }
                $result[$key][$number] = (int) $value;
            }
        }

        $result['ok'] = true;
        return $result;
    }

    /** @param array<int,int> $answers */
    public static function total(array $answers): int
    {
        return (int) array_sum($answers);
    }

    /** PHQ-9 item 9 is positive when the answer is anything other than "Not at all". */
    public static function item9Positive(array $phq9): bool
    {
        return (int) ($phq9[9] ?? 0) > 0;
    }

    /**
     * Decide whether guardian alerts must be held before any guardian SMS attempt.
     * Returns a HOLD_* reason or null when contact is not known to be unsafe.
     */
    public static function guardianHoldReason(?string $guardianAnswer, string $text): ?string
    {
        if ($guardianAnswer === 'yes') {
            return self::HOLD_STUDENT_REPORTED;
        }
        return self::describesGuardianHarm($text) ? self::HOLD_HARM_DESCRIBED : null;
    }

    /** Explicit statement that contacting the family is likely to lead to harm or retaliation. */
    public static function describesGuardianHarm(string $text): bool
    {
        $who = '(?:mama|papa|nanay|tatay|magulang|parents?|mom|dad|mother|father|guardian|tito|tita|stepdad|stepmom|kuya|lolo|lola)';
        $harm = '(?:bubugbugin|bugbugin|sasaktan|saktan|papatayin|papaluin|paluin|sasampalin|sampalin|pagbubuhatan|palalayasin|palayasin|ilalayas|hit|beat|hurt|kill|abuse|retaliat\w*|throw\s+me\s+out|kick\s+me\s+out|harm)';
        $trigger = '(?:nalaman|malaman|nasabihan|masabihan|sinabi|sabihin|natawagan|tinawagan|tawagan|tumawag|ma-?inform)';
        $patterns = [
            '~\b(?:pag|kapag|oras\s+na|kung)\s+' . $trigger . '\w*.{0,60}\b' . $who . '\b.{0,70}\b' . $harm . '\b~iu',
            '~\b' . $who . '\b.{0,40}\b(?:pag|kapag|oras\s+na|kung)\s+' . $trigger . '\w*.{0,60}\b' . $harm . '\b~iu',
            '~\b' . $harm . '\b.{0,60}\b' . $who . '\b.{0,50}\b(?:pag|kapag|oras\s+na|kung)\s+' . $trigger . '\w*~iu',
            '~\b(?:if|when)\s+(?:my\s+|you\s+(?:call|tell|contact|notify|inform)\s+(?:my\s+)?)?' . $who . '\b.{0,40}(?:finds?\s+out|knows?|gets?\s+(?:called|told|a\s+call)|is\s+(?:called|told|informed|contacted)|hears?)?.{0,70}\b' . $harm . '\b~iu',
            '~\b(?:don[\'’]?t|do\s+not|wag(?:\s+niyo)?|huwag(?:\s+niyo)?)\s+(?:call|contact|tell|inform|tawagan|sabihin\s+kay)\s+(?:my\s+|ang\s+)?' . $who . '\b.{0,70}\b' . $harm . '\b~iu',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text) === 1) {
                return true;
            }
        }
        return false;
    }

    public static function describesFamilyConflict(string $text): bool
    {
        $who = '(?:mama|papa|nanay|tatay|magulang|parents?|mom|dad|kuya|ate|bahay|family|pamilya)';
        return preg_match('~\b(?:nag-?away|away|sigaw|sinigawan|pinagalitan|argument|argued|fight|fought|yelled|scolded)\b.{0,50}\b' . $who . '\b~iu', $text) === 1
            || preg_match('~\b' . $who . '\b.{0,50}\b(?:nag-?away|away|sigaw|sinigawan|pinagalitan|argument|argued|yelled|scolded)\b~iu', $text) === 1;
    }

    /**
     * Fixed, deterministic "needs clarification" prompts for the counselor. No analysis call.
     *
     * @return list<string>
     */
    public static function clarifications(
        string $text,
        bool $hasContext,
        string $riskLevel,
        bool $item9Positive,
        ?string $guardianHoldReason
    ): array {
        $items = [];
        if ($item9Positive) {
            $items[] = 'PHQ-9 item 9 was positive. Ask the student directly about thoughts of death or self-harm.';
        }
        if ($guardianHoldReason !== null) {
            $items[] = 'The student indicated contacting home may not be safe. Confirm this privately and arrange an approved contact.';
        }
        if (self::describesFamilyConflict($text) && $guardianHoldReason === null) {
            $items[] = 'Family conflict was mentioned. Clarify whether it involves any safety concern at home.';
        }
        if (!$hasContext && in_array($riskLevel, ['MEDIUM', 'HIGH', 'CRITICAL'], true)) {
            $items[] = 'The student added no extra context. Ask what happened and how long this has been going on.';
        }
        return array_slice($items, 0, 5);
    }

    /** Human-readable reason shown to the counselor. */
    public static function holdReasonLabel(?string $reason): string
    {
        return match ($reason) {
            self::HOLD_STUDENT_REPORTED => 'The student reported that contacting their parent or guardian could make them unsafe.',
            self::HOLD_HARM_DESCRIBED => 'The student described likely harm or retaliation if their parent or guardian is contacted.',
            default => '',
        };
    }

    /**
     * Build the full server-scored screening record from validated form answers.
     * Scores remain isolated from the ML vent score and guardian SMS trigger.
     */
    public static function buildRecord(array $parsed, string $fullText, bool $hasContext, string $riskLevel): array
    {
        $phq9 = $parsed['phq9'] ?? [];
        $gad7 = $parsed['gad7'] ?? [];
        $item9Positive = self::item9Positive($phq9);
        $holdReason = self::guardianHoldReason($parsed['guardian_answer'] ?? null, $fullText);

        return [
            'completed' => true,
            'version' => self::QUESTIONNAIRE_VERSION,
            'approved' => self::QUESTIONNAIRE_APPROVED,
            'phq9_score' => self::total($phq9),
            'gad7_score' => self::total($gad7),
            'phq9_item9_positive' => $item9Positive,
            'phq9_answers' => $phq9,
            'gad7_answers' => $gad7,
            'guardian_answer' => $parsed['guardian_answer'] ?? null,
            'guardian_alert_held' => $holdReason !== null,
            'guardian_hold_reason' => $holdReason,
            'guardian_hold_label' => self::holdReasonLabel($holdReason),
            'clarifications' => self::clarifications($fullText, $hasContext, $riskLevel, $item9Positive, $holdReason),
        ];
    }

    /**
     * Compact counselor-safe summary without raw item answers, suitable as an encrypted fallback.
     */
    public static function compactSummary(array $record): array
    {
        return [
            'completed' => (bool) ($record['completed'] ?? false),
            'version' => (string) ($record['version'] ?? self::QUESTIONNAIRE_VERSION),
            'approved' => (bool) ($record['approved'] ?? self::QUESTIONNAIRE_APPROVED),
            'phq9_score' => isset($record['phq9_score']) ? (int) $record['phq9_score'] : null,
            'gad7_score' => isset($record['gad7_score']) ? (int) $record['gad7_score'] : null,
            'phq9_item9_positive' => (bool) ($record['phq9_item9_positive'] ?? false),
            'guardian_alert_held' => (bool) ($record['guardian_alert_held'] ?? false),
            'guardian_hold_reason' => isset($record['guardian_hold_reason']) && $record['guardian_hold_reason'] !== ''
                ? (string) $record['guardian_hold_reason']
                : null,
            'guardian_hold_label' => (string) ($record['guardian_hold_label'] ?? ''),
            'clarifications' => array_values(array_filter(
                is_array($record['clarifications'] ?? null) ? $record['clarifications'] : [],
                'is_string'
            )),
        ];
    }

    /** Encrypt the full screening payload at rest using CI4's configured symmetric cipher. */
    public static function encodeRecord(array $record): string
    {
        return bin2hex(\Config\Services::encrypter()->encrypt(json_encode($record, JSON_THROW_ON_ERROR)));
    }

    /** Decrypt a stored screening payload; returns null on legacy or invalid values. */
    public static function decodeRecord(?string $value): ?array
    {
        if (!$value || !ctype_xdigit($value) || strlen($value) % 2 !== 0) {
            return null;
        }
        try {
            $data = json_decode(\Config\Services::encrypter()->decrypt(hex2bin($value)), true, 8, JSON_THROW_ON_ERROR);
            return is_array($data) ? $data : null;
        } catch (\Throwable $error) {
            return null;
        }
    }

    /**
     * Normalize screening fields for the counselor dashboard.
     * Legacy vents without stored answers return completed = false so the UI renders "Not completed".
     */
    public static function summarizeForCounselor(array $ventRow, ?array $fallbackScreening = null): array
    {
        $decoded = self::decodeRecord(is_string($ventRow['screening_data'] ?? null) ? $ventRow['screening_data'] : null);
        $source = $decoded ?? (is_array($fallbackScreening) ? $fallbackScreening : []);

        $phq9Score = array_key_exists('phq9_score', $ventRow) && $ventRow['phq9_score'] !== null && $ventRow['phq9_score'] !== ''
            ? (int) $ventRow['phq9_score']
            : (isset($source['phq9_score']) ? (int) $source['phq9_score'] : null);

        $gad7Score = array_key_exists('gad7_score', $ventRow) && $ventRow['gad7_score'] !== null && $ventRow['gad7_score'] !== ''
            ? (int) $ventRow['gad7_score']
            : (isset($source['gad7_score']) ? (int) $source['gad7_score'] : null);

        $completed = ($phq9Score !== null && $gad7Score !== null) || !empty($source['completed']);
        $item9Positive = !empty($ventRow['phq9_item9_positive']) || !empty($source['phq9_item9_positive']);

        $holdReason = !empty($ventRow['guardian_hold_reason'])
            ? (string) $ventRow['guardian_hold_reason']
            : (!empty($source['guardian_hold_reason']) ? (string) $source['guardian_hold_reason'] : null);
        $held = !empty($ventRow['guardian_alert_held']) || !empty($source['guardian_alert_held']) || $holdReason !== null;
        $holdLabel = self::holdReasonLabel($holdReason);
        if ($holdLabel === '' && !empty($source['guardian_hold_label'])) {
            $holdLabel = (string) $source['guardian_hold_label'];
        }

        $clarifications = null;
        if (isset($source['clarifications']) && is_array($source['clarifications'])) {
            $clarifications = array_values(array_filter($source['clarifications'], 'is_string'));
        } else {
            $rawText = (string) ($ventRow['raw_text'] ?? '');
            $hasContext = stripos($rawText, 'Additional context:') !== false;
            $riskLevel = strtoupper((string) ($ventRow['risk_level'] ?? ''));
            $clarifications = self::clarifications($rawText, $hasContext, $riskLevel, $item9Positive, $holdReason);
        }

        return [
            'completed' => $completed,
            'phq9_score' => $completed ? $phq9Score : null,
            'gad7_score' => $completed ? $gad7Score : null,
            'phq9_item9_positive' => $item9Positive,
            'guardian_alert_held' => $held,
            'guardian_hold_reason' => $holdReason,
            'guardian_hold_label' => $holdLabel,
            'clarifications' => $clarifications,
            'questionnaire_version' => isset($source['version']) ? (string) $source['version'] : null,
            'questionnaire_approved' => !empty($source['approved']),
        ];
    }
}
