<?php

namespace Tests\Unit;

use App\Controllers\VentController;
use App\Libraries\CrueltySignals;
use App\Libraries\GroqVentClient;
use App\Libraries\VentRiskAnalyzer;
use CodeIgniter\Test\CIUnitTestCase;
use ReflectionMethod;

final class CrueltySignalsTest extends CIUnitTestCase
{
    public function testDetectsPleasureInOthersPainAndRaisesLowOrMediumToHigh(): void
    {
        $cases = [
            'masaya ako pag nakikita kong malungkot o nasasaktan yung ibang tao',
            'hindi ko alam bakit pero ang saya ko kapag nakikita kong malungkot o nasasaktan yung ibang tao, parang gumagaan pakiramdam ko pag umiiyak sila',
            'Honestly I feel weirdly happy whenever my classmates cry or get hurt. Watching other people suffer makes my day better.',
            'natatawa ako kanina nung pinagtripan namin yung transferee hanggang umiyak siya sa likod, ang sarap pala sa feeling makitang takot sila sakin',
            'minsan natatakot na ko sa sarili ko kasi pag may nakikita akong nasasaktan o binubully parang natutuwa ako imbes na maawa',
        ];

        $controller = new VentController();
        $fallback = new ReflectionMethod($controller, 'localKeywordFallback');

        foreach ($cases as $text) {
            $detected = CrueltySignals::detect($text);
            $this->assertNotNull($detected, "Expected cruelty detection for: {$text}");
            $this->assertSame('HIGH', $detected['risk_level']);
            $this->assertGreaterThanOrEqual(74, $detected['risk_percent']);

            // Enforces HIGH even if ML returned MEDIUM or LOW.
            $enforced = CrueltySignals::enforce($text, ['risk_level' => 'MEDIUM', 'risk_percent' => 50]);
            $this->assertSame('HIGH', $enforced['risk_level']);
            $this->assertSame(76.0, (float) $enforced['risk_percent']);

            // Local outage fallback also resolves to HIGH.
            $localRes = $fallback->invoke($controller, $text);
            $this->assertSame('HIGH', $localRes['risk_level']);
        }
    }

    public function testPreservesCriticalWhenCombinedWithExplicitThreatOrSelfHarm(): void
    {
        $text = 'masaya akong nakikitang nasasaktan sila at papatayin ko sila bukas';
        $resolved = VentRiskAnalyzer::resolve(
            $text,
            ['risk_level' => 'MEDIUM', 'risk_score' => 50, 'reasoning' => 'Initial score.'],
            200,
            static fn () => ['risk_level' => 'LOW', 'risk_percent' => 10]
        );
        $this->assertSame('CRITICAL', $resolved['risk_level']);
        $this->assertGreaterThanOrEqual(99.0, (float) $resolved['risk_percent']);
    }

    public function testAvoidsFalsePositivesOnGamingFictionEmpathyAndSelfContrast(): void
    {
        $benignCases = [
            'masaya ako natalo sila sa ML kanina haha',
            'hindi ako masaya pag nakikita kong nasasaktan yung kaklase ko, naaawa ako',
            'I hate seeing other people get hurt or cry at school',
            'masaya ako ngayon kahit malungkot ako kahapon kasi tinulungan ako ng mga kaklase ko',
            'Ang saya nung kdrama kahit umiiyak yung character sa ending',
            'masaya ako nanalo kami sa basketball tournament kahit napagod kalaban',
        ];

        foreach ($benignCases as $text) {
            $this->assertNull(CrueltySignals::detect($text), "Unexpected cruelty detection for: {$text}");
        }
    }

    public function testGroqClientMapsCrueltyCategoryToHigh(): void
    {
        $payload = json_encode([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'triage_category'     => 'cruelty_or_harm_pleasure',
                        'risk_level'          => 'MEDIUM',
                        'risk_score'          => 52,
                        'sarcasm_or_hyperbole' => false,
                        'taglish_nuance'      => '',
                        'counselor_reasoning' => 'Student reports feeling happy seeing others sad or hurt; prioritize counselor check-in.',
                    ]),
                ],
            ]],
        ], JSON_THROW_ON_ERROR);

        $parsed = GroqVentClient::parseApiResponse($payload);
        $this->assertNotNull($parsed);
        $this->assertSame('HIGH', $parsed['risk_level']);
        $this->assertGreaterThanOrEqual(74, $parsed['risk_score']);
    }
}
