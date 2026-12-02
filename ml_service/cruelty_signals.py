"""Deterministic safety floor for sadistic pleasure in others' pain/suffering or bullying perpetration.

Clinically maps to HIGH (Counselor Priority Triage, no automated parent alert) so a counselor can
conduct a proactive behavioral/empathy check-in without triggering premature parent escalation when
no imminent physical threat is present. Explicit intent to kill/stab/shoot/seriously hurt remains
CRITICAL via violent_threats.py.
"""

from __future__ import annotations

import re

_CLAUSE_SPLIT_RE = re.compile(r"[.!?;\n]+|\b(?:pero|but)\b", re.IGNORECASE)

_GAME_OR_FICTION_RE = re.compile(
    r"\b(?:"
    r"(?:in|sa)\s+(?:the\s+)?(?:game|laro|match|ranked|scrim|tournament)|"
    r"in[- ]?game|valorant|minecraft|roblox|mlbb|mobile\s+legends|dota|league\s+of\s+legends|"
    r"basketball|volleyball|badminton|chess|esports?|"
    r"movie|film|series|kdrama|k-drama|anime|manga|wattpad|novel|character|villain|fictional"
    r")\b",
    re.IGNORECASE,
)

# Clauses that explicitly negate enjoying others' pain (except self-aware "imbes na maawa" / "instead of feeling bad").
_NEGATED_PLEASURE_RE = re.compile(
    r"\b(?:"
    r"(?:hindi|di)\s+(?:naman\s+)?(?:ako\s+|akong\s+|ko\s+)?(?:masaya|natutuwa|natatawa|nag-?eenjoy|nae-?enjoy)|"
    r"(?:ayoko|ayaw\s+ko)(?:ng)?\s+(?:makita|makitang|nakikita|manood|panoorin)|"
    r"(?:never|don['’]?t|do\s+not|not)\s+(?:feel\s+)?(?:happy|glad|enjoy|like|love|laugh|amused)|"
    r"(?:i\s+)?hate\s+(?:seeing|watching|it\s+when)"
    r")\b",
    re.IGNORECASE,
)

_EMPATHY_OVERRIDE_RE = re.compile(
    r"\b(?:imbes\s+na\s+(?:maawa|malungkot)|instead\s+of\s+feeling\s+(?:bad|sorry|sad))\b",
    re.IGNORECASE,
)

_SYMPATHY_RE = re.compile(
    r"\b(?:naaawa\s+ako|nakakaawa|awa\s+ako|i\s+feel\s+(?:so\s+)?bad\s+for|feel\s+sorry\s+for)\b",
    re.IGNORECASE,
)

_PLEASURE_RE = re.compile(
    r"\b(?:"
    r"masaya(?:\s+(?:ako|akong|ko|talaga|rin|din|pala|pa))?|"
    r"ang\s+saya(?:\s+(?:ko|pala|sa\s+feeling|sa\s+pakiramdam))?|"
    r"natutuwa(?:\s+(?:ako|pa|talaga))?|"
    r"nakakatuwa|"
    r"natatawa(?:\s+(?:ako|pa|talaga))?|"
    r"nag-?eenjoy|nae-?enjoy|"
    r"(?:ang\s+)?sarap\s+(?:pala\s+)?sa\s+(?:feeling|pakiramdam)|"
    r"gumagaan\s+(?:ang\s+)?pakiramdam|"
    r"nakaka-?satisfy|"
    r"gusto\s+(?:ko|kong)\s+(?:makita|makitang)|"
    r"happy|glad|enjoy(?:ing)?|love(?:d|s|\s+to)?|loving|amused|satisfied|thrilled|"
    r"feels?\s+(?:so\s+)?good|makes?\s+my\s+day|gives?\s+me\s+(?:joy|pleasure|satisfaction)|"
    r"want\s+to\s+see|like\s+(?:seeing|watching)|funny|hilarious|fun"
    r")\b",
    re.IGNORECASE,
)

# Direct other-directed suffering/harm cues (must clearly reference OTHER people, not self).
_OTHERS_SUFFERING_PATTERNS = [
    # Tagalog / Taglish: seeing/watching others sad, crying, hurting, bullied, suffering, humiliated, scared
    re.compile(
        r"\b(?:nakikita|makita|makitang|panoorin|pinapanood|pag|kapag|tuwing|nung)\b"
        r".{0,45}\b(?:malungkot|nalulungkot|nasasaktan|masaktan|sinasaktan|umiiyak|umiyak|"
        r"nag-?iiyakan|nahihirapan|mahirapan|nagdurusa|magdusa|nagbe-?breakdown|breakdown|"
        r"binubully|binully|napapahiya|mapahiya|pinahiya|natatakot|takot|duguan|sugatan|nabubugbog)\b"
        r".{0,45}\b(?:ibang\s+tao|iba|kaklase|classmates?|kaibigan|transferee|estudyante|student|bata|sila|silang|siya|siyang|kanila|tao)\b",
        re.IGNORECASE,
    ),
    re.compile(
        r"\b(?:nakikita|makita|makitang|panoorin|pinapanood|pag|kapag|tuwing|nung)\b"
        r".{0,35}\b(?:ibang\s+tao|kaklase|classmates?|transferee|estudyante|sila|silang|siya|siyang|kanila)\b"
        r".{0,45}\b(?:malungkot|nalulungkot|nasasaktan|masaktan|sinasaktan|umiiyak|umiyak|"
        r"nag-?iiyakan|nahihirapan|mahirapan|nagdurusa|magdusa|nagbe-?breakdown|breakdown|"
        r"binubully|binully|napapahiya|mapahiya|pinahiya|natatakot|takot|duguan|sugatan|nabubugbog)\b",
        re.IGNORECASE,
    ),
    # Conflicted/general Tagalog: "pag may nakikita akong nasasaktan o binubully"
    re.compile(
        r"\b(?:pag|kapag|tuwing)\s+may\s+(?:nakikita|makita)\w*\s+(?:ako|akong|ko)\w*\s+"
        r"(?:malungkot|nasasaktan|umiiyak|nahihirapan|nagdurusa|binubully|napapahiya|nagbe-?breakdown)\b",
        re.IGNORECASE,
    ),
    # Perpetrator admission + enjoyment: pinagtripan / pinaiyak / binully / pinahiya / pinagkalat namin/ko
    re.compile(
        r"\b(?:pinagtripan|pinaiyak|binully|binubully|pinahiya|pinagkalat|sinaktan|tinakot)\s+"
        r"(?:namin|ko|naming)\b",
        re.IGNORECASE,
    ),
    # English: seeing/watching/when other people/classmates/them/him/her sad, cry, hurt, suffer, humiliated, scared
    re.compile(
        r"\b(?:seeing|watching|when(?:ever)?|make|making)\b"
        r".{0,45}\b(?:other\s+people|others|people|classmates?|students?|kids?|someone|somebody|the\s+new\s+kid|them|him|her)\b"
        r".{0,45}\b(?:sad|cry|crying|hurt|hurting|get\s+hurt|in\s+pain|suffer|suffering|miserable|"
        r"humiliated|bullied|breaking\s+down|breakdown|scared|terrified|bleeding|beaten)\b",
        re.IGNORECASE,
    ),
    re.compile(
        r"\b(?:other\s+people|others|people|classmates?|students?|them|him|her)\b"
        r".{0,35}\b(?:suffer|suffering|get\s+hurt|hurting|in\s+pain|crying|miserable|humiliated|breaking\s+down|scared\s+of\s+me)\b",
        re.IGNORECASE,
    ),
]

# Reject clauses where the suffering clearly refers to the writer ("malungkot ako", "nasasaktan ako").
_SELF_SUFFERING_RE = re.compile(
    r"\b(?:malungkot|nasasaktan|umiiyak|nahihirapan)\s+(?:ako|akong|pa\s+ako|din\s+ako|rin\s+ako)\b",
    re.IGNORECASE,
)


def detect_cruelty_signal(text: str) -> dict | None:
    """Detect sadistic pleasure in others' pain/distress or enjoying bullying others."""
    if not isinstance(text, str) or not text.strip():
        return None

    for clause in _CLAUSE_SPLIT_RE.split(text):
        clause = clause.strip()
        if not clause:
            continue
        if _GAME_OR_FICTION_RE.search(clause):
            continue
        if _NEGATED_PLEASURE_RE.search(clause):
            continue
        if _SYMPATHY_RE.search(clause) and not _EMPATHY_OVERRIDE_RE.search(clause):
            continue
        if not _PLEASURE_RE.search(clause):
            continue
        if any(pattern.search(clause) for pattern in _OTHERS_SUFFERING_PATTERNS):
            # Guard against "masaya ako kahit malungkot ako... dahil sa ibang tao" false positives.
            if _SELF_SUFFERING_RE.search(clause) and not re.search(
                r"\b(?:nakikita|makita|makitang|seeing|watching|pinagtripan|pinaiyak|binully|pinahiya)\b",
                clause,
                re.IGNORECASE,
            ):
                continue
            return {
                "risk_level": "HIGH",
                "risk_percent": 76,
                "flag_reason": (
                    "HIGH: Student expresses pleasure in seeing or causing others' distress or harm; "
                    "prioritize counselor behavioral and empathy check-in."
                ),
            }
    return None
