<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\RiskSetting;
use App\Services\Analytics\AnalyticsFilters;
use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\StudentIndicators;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\BuildsSchool;
use Tests\TestCase;

class IndicatorCalculatorTest extends TestCase
{
    use BuildsSchool, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildSchool();
    }

    private function indicators(array $filters = []): StudentIndicators
    {
        $service = app(AnalyticsService::class);
        $service->flush();

        return $service->analyse($this->responsable, AnalyticsFilters::fromArray($filters))[$this->student->id]->indicators;
    }

    public function test_average_is_weighted_by_grade_then_by_module(): void
    {
        $other = Module::query()->create(['code' => 'BDD', 'name' => 'Bases de données', 'coefficient' => 1]);
        $this->class->teachings()->create(['module_id' => $other->id, 'planned_hours' => 50]);
        $this->grade(10, 20, 1);
        $this->grade(16, 10, 2);
        $this->grade(8, 5, 1, module: $other);

        // Algorithmique : (10 + 2 × 16) / 3 = 14 ; général : (14 × 2 + 8) / 3 = 12.
        $this->assertSame(12.0, $this->indicators()->average);
        $this->assertSame(8.0, $this->indicators(['module_id' => $other->id])->average);
    }

    public function test_attendance_uses_elapsed_planned_hours(): void
    {
        $this->absence(4, 10);
        $this->absence(3, 5, justified: true);

        // 70 jours écoulés × 1 h = 70 h prévues.
        $this->assertSame(70.0, $this->indicators()->plannedHours);
        $this->assertSame(90.0, $this->indicators()->attendance);

        RiskSetting::current()->update(['count_justified_absences' => false]);
        $this->assertSame(94.29, $this->indicators()->attendance);
    }

    public function test_attendance_respects_the_selected_period(): void
    {
        $this->absence(5, 30);
        $this->absence(2, 3);

        $indicators = $this->indicators(['from' => '2026-12-01', 'to' => '2026-12-10']);

        $this->assertSame(80.0, $indicators->attendance);
    }

    public function test_absent_data_is_unknown_not_zero(): void
    {
        $indicators = $this->indicators();

        $this->assertNull($indicators->average);
        $this->assertNull($indicators->attendance);
        $this->assertNull($indicators->loginRegularity);
        $this->assertNull($indicators->inactivity);
    }

    public function test_student_without_logins_is_inactive_when_the_class_has_logins(): void
    {
        $this->login(2, $this->makeStudent('S002', $this->class));

        $indicators = $this->indicators();

        $this->assertSame(0.0, $indicators->loginRegularity);
        $this->assertSame(70, $indicators->inactivity);
    }

    public function test_login_regularity_change_and_inactivity(): void
    {
        // Semaines actives (2 jours distincts) : la 1re et la 6e avant aujourd'hui, sur 10.
        foreach ([3, 4, 36, 37, 38, 50] as $daysAgo) {
            $this->login($daysAgo);
        }

        $indicators = $this->indicators();

        $this->assertSame(20.0, $indicators->loginRegularity);
        $this->assertSame(3, $indicators->inactivity);
        $this->assertSame(-50.0, $indicators->loginChange); // 2 connexions contre 4
    }

    public function test_grade_trend_needs_three_grades_spread_over_three_weeks(): void
    {
        foreach ([1, 2, 3] as $daysAgo) {
            $this->grade(5 * $daysAgo, $daysAgo);
        }
        $this->assertNull($this->indicators()->gradeTrend);
        $this->student->grades()->delete();

        $this->grade(15, 60);
        $this->grade(13, 30);
        $this->assertNull($this->indicators()->gradeTrend);

        $this->grade(11, 0);
        $this->assertSame(-2.0, $this->indicators()->gradeTrend);
    }

    public function test_query_count_does_not_depend_on_the_number_of_students(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->indicators();

            return count(DB::getQueryLog());
        };

        $before = $count();
        foreach (range(10, 40) as $i) {
            $this->makeStudent("S0{$i}", $this->class);
        }

        $this->assertSame($before, $count());
    }
}
