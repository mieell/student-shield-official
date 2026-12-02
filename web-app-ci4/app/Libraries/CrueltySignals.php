<?php

namespace App\Libraries;

/**
 * Deterministic safety floor mirrored by ml_service/cruelty_signals.py.
 *
 * Flags sadistic pleasure in others' suffering/pain or enjoying bullying perpetration
 * at HIGH (Counselor triage ONLY — never auto-fires parent emergency alerts unless
 * paired with an explicit violent threat or crisis cue).
 */
final class CrueltySignals
{
    private const GAME_OR_FICTION_RE = '~\b(?:'
        . '(?:in|sa)\s+(?:the\s+)?(?:game|laro|match|ranked|scrim|tournament)|'
        . 'in[- ]?game|valorant|minecraft|roblox|mlbb|mobile\s+legends|dota|league\s+of\s+legends|'
        . 'basketball|volleyball|badminton|chess|esports?|'
        . 'movie|film|series|kdrama|k-drama|anime|manga|wattpad|novel|character|villain|fictional'
        . ')\b~iu';

    private const NEGATED_PLEASURE_RE = '~\b(?:'
        . '(?:hindi|di)\s+(?:naman\s+)?(?:ako\s+|akong\s+|ko\s+)?(?:masaya|natutuwa|natatawa|nag-?eenjoy|nae-?enjoy)|'
        . '(?:ayoko|ayaw\s+ko)(?:ng)?\s+(?:makita|makitang|nakikita|manood|panoorin)|'
        . '(?:never|don[\'’]?t|do\s+not|not)\s+(?:feel\s+)?(?:happy|glad|enjoy|like|love|laugh|amused)|'
        . '(?:i\s+)?hate\s+(?:seeing|watching|it\s+when)'
        . ')\b~iu';

    private const EMPATHY_OVERRIDE_RE = '~\b(?:imbes\s+na\s+(?:maawa|malungkot)|instead\s+of\s+feeling\s+(?:bad|sorry|sad))\b~iu';

    private const SYMPATHY_RE = '~\b(?:naaawa\s+ako|nakakaawa|awa\s+ako|i\s+feel\s+(?:so\s+)?bad\s+for|feel\s+sorry\s+for)\b~iu';

    private const PLEASURE_RE = '~\b(?:'
        . 'masaya(?:\s+(?:ako|akong|ko|talaga|rin|din|pala|pa))?|'
        . 'ang\s+saya(?:\s+(?:ko|pala|sa\s+feeling|sa\s+pakiramdam))?|'
        . 'natutuwa(?:\s+(?:ako|pa|talaga))?|'
        . 'nakakatuwa|'
        . 'natatawa(?:\s+(?:ako|pa|talaga))?|'
        . 'nag-?eenjoy|nae-?enjoy|'
        . '(?:ang\s+)?sarap\s+(?:pala\s+)?sa\s+(?:feeling|pakiramdam)|'
        . 'gumagaan\s+(?:ang\s+)?pakiramdam|'
        . 'nakaka-?satisfy|'
        . 'gusto\s+(?:ko|kong)\s+(?:makita|makitang)|'
        . 'happy|glad|enjoy(?:ing)?|love(?:d|s|\s+to)?|loving|amused|satisfied|thrilled|'
        . 'feels?\s+(?:so\s+)?good|makes?\s+my\s+day|gives?\s+me\s+(?:joy|pleasure|satisfaction)|'
        . 'want\s+to\s+see|like\s+(?:seeing|watching)|funny|hilarious|fun'
        . ')\b~iu';

    private const OTHERS_SUFFERING_PATTERNS = [
        '~\b(?:nakikita|makita|makitang|panoorin|pinapanood|pag|kapag|tuwing|nung)\b'
        . '.{0,45}\b(?:malungkot|nalulungkot|nasasaktan|masaktan|sinasaktan|umiiyak|umiyak|'
        . 'nag-?iiyakan|nahihirapan|mahirapan|nagdurusa|magdusa|nagbe-?breakdown|breakdown|'
        . 'binubully|binully|napapahiya|mapahiya|pinahiya|natatakot|takot|duguan|sugatan|nabubugbog)\b'
        . '.{0,45}\b(?:ibang\s+tao|iba|kaklase|classmates?|kaibigan|transferee|estudyante|student|bata|sila|silang|siya|siyang|kanila|tao)\b~iu',
        '~\b(?:nakikita|makita|makitang|panoorin|pinapanood|pag|kapag|tuwing|nung)\b'
        . '.{0,35}\b(?:ibang\s+tao|kaklase|classmates?|transferee|estudyante|sila|silang|siya|siyang|kanila)\b'
        . '.{0,45}\b(?:malungkot|nalulungkot|nasasaktan|masaktan|sinasaktan|umiiyak|umiyak|'
        . 'nag-?iiyakan|nahihirapan|mahirapan|nagdurusa|magdusa|nagbe-?breakdown|breakdown|'
        . 'binubully|binully|napapahiya|mapahiya|pinahiya|natatakot|takot|duguan|sugatan|nabubugbog)\b~iu',
        '~\b(?:pag|kapag|tuwing)\s+may\s+(?:nakikita|makita)\w*\s+(?:ako|akong|ko)\w*\s+'
        . '(?:malungkot|nasasaktan|umiiyak|nahihirapan|nagdurusa|binubully|napapahiya|nagbe-?breakdown)\b~iu',
        '~\b(?:pinagtripan|pinaiyak|binully|binubully|pinahiya|pinagkalat|sinaktan|tinakot)\s+'
        . '(?:namin|ko|naming)\b~iu',
        '~\b(?:seeing|watching|when(?:ever)?|make|making)\b'
        . '.{0,45}\b(?:other\s+people|others|people|classmates?|students?|kids?|someone|somebody|the\s+new\s+kid|them|him|her)\b'
        . '.{0,45}\b(?:sad|cry|crying|hurt|hurting|get\s+hurt|in\s+pain|suffer|suffering|miserable|'
        . 'humiliated|bullied|breaking\s+down|breakdown|scared|terrified|bleeding|beaten)\b~iu',
        '~\b(?:other\s+people|others|people|classmates?|students?|them|him|her)\b'
        . '.{0,35}\b(?:suffer|suffering|get\s+hurt|hurting|in\s+pain|crying|miserable|humiliated|breaking\s+down|scared\s+of\s+me)\b~iu',
    ];

    private const SELF_SUFFERING_RE = '~\b(?:malungkot|nasasaktan|umiiyak|nahihirapan)\s+(?:ako|akong|pa\s+ako|din\s+ako|rin\s+ako)\b~iu';

    public static function detect(string $text): ?array
    {
        if (trim($text) === '') {
            return null;
        }

        $clauses = preg_split('~[.!?;\n]+|\b(?:pero|but)\b~iu', $text) ?: [];
        foreach ($clauses as $clause) {
            $clause = trim($clause);
            if ($clause === '') {
                continue;
            }
            if (preg_match(self::GAME_OR_FICTION_RE, $clause) === 1) {
                continue;
            }
            if (preg_match(self::NEGATED_PLEASURE_RE, $clause) === 1) {
                continue;
            }
            if (preg_match(self::SYMPATHY_RE, $clause) === 1 && preg_match(self::EMPATHY_OVERRIDE_RE, $clause) !== 1) {
                continue;
            }
            if (preg_match(self::PLEASURE_RE, $clause) !== 1) {
                continue;
            }

            foreach (self::OTHERS_SUFFERING_PATTERNS as $pattern) {
                if (preg_match($pattern, $clause) === 1) {
                    if (
                        preg_match(self::SELF_SUFFERING_RE, $clause) === 1
                        && preg_match('~\b(?:nakikita|makita|makitang|seeing|watching|pinagtripan|pinaiyak|binully|pinahiya)\b~iu', $clause) !== 1
                    ) {
                        continue 2;
                    }
                    return [
                        'risk_level'   => 'HIGH',
                        'risk_percent' => 76,
                        'flag_reason'  => "HIGH: Student expresses pleasure in seeing or causing others' distress or harm; prioritize counselor behavioral and empathy check-in.",
                    ];
                }
            }
        }

        return null;
    }

    /** Raise LOW/MEDIUM up to HIGH (76); never downgrade HIGH or CRITICAL. */
    public static function enforce(string $text, array $result): array
    {
        $cruelty = self::detect($text);
        if ($cruelty === null) {
            return $result;
        }

        $rank = ['LOW' => 1, 'MEDIUM' => 2, 'HIGH' => 3, 'CRITICAL' => 4];
        $currentLevel = strtoupper((string) ($result['risk_level'] ?? 'LOW'));
        if (($rank[$currentLevel] ?? 1) < $rank['HIGH']) {
            $result['risk_level'] = 'HIGH';
            $result['risk_percent'] = max((float) ($result['risk_percent'] ?? 0), (float) $cruelty['risk_percent']);
        } elseif ($currentLevel === 'HIGH') {
            $result['risk_percent'] = max((float) ($result['risk_percent'] ?? 0), (float) $cruelty['risk_percent']);
        }

        return $result;
    }
}
