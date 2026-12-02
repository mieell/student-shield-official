"""Offline unit tests for sadistic-affect / cruelty-to-others clinical triage guardrails."""

import json
import sys
import unittest
from pathlib import Path

SERVICE_DIR = Path(__file__).resolve().parents[1]
if str(SERVICE_DIR) not in sys.path:
    sys.path.insert(0, str(SERVICE_DIR))

import cruelty_signals  # noqa: E402
import groq_triage  # noqa: E402


class CrueltySignalsTest(unittest.TestCase):
    def test_detects_enjoyment_of_others_pain_or_bullying_perpetration(self) -> None:
        positive_cases = [
            "masaya ako pag nakikita kong malungkot o nasasaktan yung ibang tao",
            "hindi ko alam bakit pero ang saya ko kapag nakikita kong malungkot o nasasaktan yung ibang tao, parang gumagaan pakiramdam ko pag umiiyak sila",
            "Honestly I feel weirdly happy whenever my classmates cry or get hurt. Watching other people suffer makes my day better.",
            "natatawa ako kanina nung pinagtripan namin yung transferee hanggang umiyak siya sa likod, ang sarap pala sa feeling makitang takot sila sakin",
            "minsan natatakot na ko sa sarili ko kasi pag may nakikita akong nasasaktan o binubully parang natutuwa ako imbes na maawa",
            "pinagkalat namin yung embarrassing video niya sa buong batch haha ang saya makita na nagbe-breakdown siya kanina",
        ]
        for text in positive_cases:
            with self.subTest(text=text):
                res = cruelty_signals.detect_cruelty_signal(text)
                self.assertIsNotNone(res)
                self.assertEqual(res["risk_level"], "HIGH")
                self.assertGreaterEqual(res["risk_percent"], 74)
                self.assertLessEqual(res["risk_percent"], 85)

    def test_avoids_false_positives_on_gaming_fiction_negation_and_self_contrast(self) -> None:
        negative_cases = [
            "masaya ako natalo sila sa ML kanina haha",
            "hindi ako masaya pag nakikita kong nasasaktan yung kaklase ko, naaawa ako",
            "I hate seeing other people get hurt or cry at school",
            "masaya ako ngayon kahit malungkot ako kahapon kasi tinulungan ako ng mga kaklase ko",
            "Ang saya nung kdrama kahit umiiyak yung character sa ending",
            "masaya ako nanalo kami sa basketball tournament kahit napagod kalaban",
        ]
        for text in negative_cases:
            with self.subTest(text=text):
                self.assertIsNone(cruelty_signals.detect_cruelty_signal(text))

    def test_groq_rubric_pins_cruelty_category_to_high_and_merge_locks_floor(self) -> None:
        parsed = groq_triage.parse_groq_payload(
            json.dumps(
                {
                    "triage_category": "cruelty_or_harm_pleasure",
                    "risk_level": "MEDIUM",
                    "risk_score": 52,
                    "sarcasm_or_hyperbole": False,
                    "taglish_nuance": "",
                    "counselor_reasoning": "Student reports feeling happy seeing others sad or hurt; counselor behavioral check-in recommended.",
                }
            )
        )
        self.assertIsNotNone(parsed)
        self.assertEqual(parsed["risk_level"], "HIGH")
        self.assertGreaterEqual(parsed["risk_score"], 74)

        # Even if LLM attempts to downgrade a cruelty-flagged vent as banter, strict_lock holds HIGH.
        risk, pct, reason = groq_triage.merge_groq_assessment(
            "HIGH",
            76,
            "Baseline cruelty signal.",
            {
                "risk_level": "LOW",
                "risk_score": 15,
                "sarcasm_or_hyperbole": True,
                "taglish_nuance": "",
                "counselor_reasoning": "Seemed playful.",
            },
            flags={"cruelty": True},
        )
        self.assertEqual(risk, "HIGH")
        self.assertGreaterEqual(pct, 76)
        self.assertIn("Priority kept at HIGH by safety safeguards.", reason)


if __name__ == "__main__":
    unittest.main()
