<?php

namespace Tests\Feature;

use App\Enums\AlertStatus;
use App\Enums\AlertType;
use App\Enums\RiskLevel;
use App\Models\RiskAlert;
use App\Models\RiskAssessment;
use App\Models\RiskRule;
use App\Services\Risk\RiskEvaluationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuildsSchool;
use Tests\TestCase;

class RiskEvaluationTest extends TestCase
{
    use BuildsSchool, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildSchool();
    }

    private function evaluate(?string $date = null): array
    {
        return app(RiskEvaluationService::class)->evaluate($date ? CarbonImmutable::parse($date) : null);
    }

    /** Bon élève il y a un mois, en grande difficulté ensuite. */
    private function degradingStudent(): void
    {
        $this->grade(15, 60);
        $this->grade(15, 50);
        $this->absence(1, 45);
        $this->grade(2, 6);
        $this->grade(1, 4);
        $this->grade(1, 2);
        $this->absence(8, 5);
        $this->absence(8, 6);
        $this->absence(8, 7);
    }

    public function test_history_is_recorded_and_level_increase_raises_an_alert(): void
    {
        $this->degradingStudent();
        $this->evaluate('2026-11-10');
        $this->assertSame(0, RiskAlert::query()->count());

        $summary = $this->evaluate();

        $this->assertSame(['students' => 1, 'alerts' => 1], $summary);
        $this->assertSame(2, RiskAssessment::query()->count());
        $alert = RiskAlert::query()->sole();
        $this->assertSame(AlertType::LevelUp, $alert->type);
        $this->assertSame(RiskLevel::Low, $alert->previous_level);
        $this->assertSame(RiskLevel::High, $alert->level);
        $this->assertStringContainsString('Moyenne générale', $alert->message);
    }

    public function test_same_day_evaluation_is_idempotent(): void
    {
        $this->degradingStudent();
        $this->evaluate();
        $this->assertSame(0, $this->evaluate()['alerts']);

        $this->assertSame(1, RiskAssessment::query()->count());
        $this->assertSame(1, RiskAlert::query()->count());
    }

    public function test_handled_alert_survives_a_correction_but_new_one_is_removed(): void
    {
        $this->degradingStudent();
        $this->evaluate();
        $this->student->grades()->update(['score' => 15]);
        $this->student->absences()->update(['hours' => 0.5]);
        $this->evaluate();
        $this->assertSame(0, RiskAlert::query()->count());

        $this->student->grades()->update(['score' => 1]);
        $this->evaluate();
        RiskAlert::query()->sole()->update(['status' => AlertStatus::InProgress]);
        $this->student->grades()->update(['score' => 15]);
        $this->evaluate();
        $this->assertSame(1, RiskAlert::query()->count());
    }

    public function test_improvement_is_recorded(): void
    {
        $this->grade(3, 65);
        $this->absence(5, 65);
        $this->evaluate('2026-10-15');
        $this->grade(18, 2, 20);
        $this->evaluate();

        $this->assertSame(
            [AlertType::LevelUp, AlertType::LevelDown],
            RiskAlert::query()->orderBy('raised_on')->get()->pluck('type')->all(),
        );
    }

    public function test_changing_rules_does_not_rewrite_history(): void
    {
        $this->degradingStudent();
        $this->evaluate();
        RiskRule::query()->update(['weight' => 1, 'start_threshold' => 0, 'critical_threshold' => 0]);

        $factor = collect(RiskAssessment::query()->sole()->factors)->firstWhere('factor', 'average');
        $this->assertSame(30, $factor['weight']);
        $this->assertEquals(12, $factor['start']);
    }

    public function test_command_rejects_a_future_date(): void
    {
        $this->artisan('risk:evaluate --date=2030-01-01')->assertFailed();
        $this->artisan('risk:evaluate')->assertSuccessful();
    }
}
