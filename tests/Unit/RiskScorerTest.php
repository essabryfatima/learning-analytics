<?php

namespace Tests\Unit;

use App\Enums\RiskFactor;
use App\Enums\RiskLevel;
use App\Services\Analytics\Statistics;
use App\Services\Analytics\StudentIndicators;
use App\Services\Risk\FactorRule;
use App\Services\Risk\RiskConfiguration;
use App\Services\Risk\RiskScorer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RiskScorerTest extends TestCase
{
    private function config(bool $vigilance = true): RiskConfiguration
    {
        return new RiskConfiguration([
            new FactorRule(RiskFactor::Average, 30, 12, 8, 'conseil', 'conseil critique'),
            new FactorRule(RiskFactor::Attendance, 25, 90, 65),
            new FactorRule(RiskFactor::LoginRegularity, 15, 75, 25),
            new FactorRule(RiskFactor::GradeTrend, 10, -0.5, -3),
            new FactorRule(RiskFactor::LoginChange, 10, -20, -80),
            new FactorRule(RiskFactor::Inactivity, 10, 7, 21),
        ], vigilanceRule: $vigilance);
    }

    public static function severities(): array
    {
        return [
            'au-dessus du seuil' => [12, 8, 15, 0],
            'au seuil de début' => [12, 8, 12, 0],
            'milieu' => [12, 8, 10, 50],
            'au seuil critique' => [12, 8, 8, 100],
            'au-delà du critique' => [12, 8, 2, 100],
            'sens inverse' => [7, 21, 14, 50],
            'valeurs négatives' => [-0.5, -3, -1, 20],
        ];
    }

    #[DataProvider('severities')]
    public function test_severity_is_linear_between_thresholds(float $start, float $critical, float $value, float $expected): void
    {
        $rule = new FactorRule(RiskFactor::Average, 10, $start, $critical);

        $this->assertEqualsWithDelta($expected, $rule->severity($value), 0.001);
    }

    /** Exemple chiffré de docs/01-conception.md, section 4.4. */
    public function test_documented_example(): void
    {
        $result = (new RiskScorer)->score(new StudentIndicators(9, 80, 50, -1, -50, 7), $this->config());

        $this->assertSame(47.0, $result->score);
        $this->assertSame(RiskLevel::Medium, $result->level);
        $this->assertSame(100.0, $result->coverage);
        $this->assertEqualsWithDelta(47, array_sum(array_column($result->factors, 'contribution')), 0.1);
        $this->assertSame(RiskFactor::Average, $result->factors[0]->factor);
        $this->assertSame('conseil', $result->factors[0]->recommendation);
    }

    public function test_missing_data_is_excluded_not_replaced_by_zero(): void
    {
        $result = (new RiskScorer)->score(new StudentIndicators(average: 8, attendance: 90), $this->config());

        // Poids mesurés : 30 + 25 sur 100 ; score = 30 × 100 / 55.
        $this->assertSame(55.0, $result->coverage);
        $this->assertSame(54.5, $result->score);
    }

    public function test_student_is_not_classified_when_coverage_is_too_low(): void
    {
        $result = (new RiskScorer)->score(new StudentIndicators(average: 3), $this->config());

        $this->assertNull($result->score);
        $this->assertNull($result->level);
    }

    public function test_vigilance_rule_raises_a_low_level_to_medium(): void
    {
        $indicators = new StudentIndicators(16, 98, 100, 0, 0, 30);
        $scorer = new RiskScorer;

        $this->assertSame(RiskLevel::Medium, $scorer->score($indicators, $this->config())->level);
        $this->assertTrue($scorer->score($indicators, $this->config())->raisedByVigilance);
        $this->assertSame(RiskLevel::Low, $scorer->score($indicators, $this->config(false))->level);
    }

    public function test_no_active_rule_gives_no_classification(): void
    {
        $this->assertNull((new RiskScorer)->score(new StudentIndicators(10), new RiskConfiguration([]))->level);
    }

    public function test_pooled_slope_ignores_differences_between_modules(): void
    {
        $this->assertEqualsWithDelta(-0.1, Statistics::pooledSlope([[[0, 15], [10, 14], [20, 13]]]), 0.0001);
        $this->assertNull(Statistics::pooledSlope([[[5, 10], [5, 12]]]));
        // Deux modules stables, le second plus difficile et évalué plus tard : aucune baisse.
        $this->assertEqualsWithDelta(0, Statistics::pooledSlope([[[0, 16], [10, 16]], [[30, 8], [40, 8]]]), 0.0001);
    }
}
