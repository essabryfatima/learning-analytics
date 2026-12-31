<?php

namespace Tests\Feature;

use App\Enums\AlertStatus;
use App\Filament\Pages\AtRiskStudents;
use App\Filament\Resources\RiskAlertResource\Pages\ListRiskAlerts;
use App\Filament\Resources\StudentResource;
use App\Models\RiskAlert;
use App\Models\Student;
use App\Models\User;
use App\Services\Analytics\AnalyticsFilters;
use App\Services\Analytics\AnalyticsService;
use App\Services\Risk\RiskEvaluationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BuildsSchool;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use BuildsSchool, RefreshDatabase;

    private Student $outsider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildSchool();
        $other = $this->makeClass('AUTRE');
        $other->teachings()->create(['module_id' => $this->module->id, 'planned_hours' => 100]);
        $this->outsider = $this->makeStudent('X001', $other);

        foreach ([$this->student, $this->outsider] as $student) {
            $this->grade(3, 5, student: $student);
            $this->absence(9, 5, student: $student);
        }

        app(RiskEvaluationService::class)->evaluate();
    }

    public static function pages(): array
    {
        return [
            ['/', true], ['/etudiants-a-risque', true], ['/alertes', true], ['/methodologie', true], ['/etudiants', true], ['/imports', true],
            ['/regles-de-risque', false], ['/classes', false], ['/modules', false], ['/utilisateurs', false],
            ['/etudiants/nouveau', false], ['/classes/nouvelle', false],
        ];
    }

    #[DataProvider('pages')]
    public function test_pages_follow_the_role(string $url, bool $teacherAllowed): void
    {
        $this->get($url)->assertRedirect('/login');
        $this->actingAs($this->responsable)->get($url)->assertOk();
        $this->flushSession(); // Filament déconnecte une session dont l'utilisateur change
        $this->actingAs($this->teacher)->get($url)->assertStatus($teacherAllowed ? 200 : 403);
    }

    public function test_inactive_account_is_refused(): void
    {
        $this->teacher->update(['is_active' => false]);

        $this->actingAs($this->teacher)->get('/')->assertForbidden();
    }

    public function test_teacher_only_reaches_students_of_their_classes(): void
    {
        $this->actingAs($this->teacher);

        $this->get(StudentResource::getUrl('view', ['record' => $this->student]))->assertOk();
        $this->get(StudentResource::getUrl('view', ['record' => $this->outsider]))->assertNotFound();
        $this->get(StudentResource::getUrl('edit', ['record' => $this->student]))->assertForbidden();
    }

    public function test_forged_filters_do_not_widen_the_teacher_scope(): void
    {
        $analyses = app(AnalyticsService::class)->analyse($this->teacher, AnalyticsFilters::fromArray([
            'school_class_id' => $this->outsider->school_class_id, 'student_id' => $this->outsider->id,
        ]));

        $this->assertCount(0, $analyses);
    }

    public function test_at_risk_list_and_alerts_are_scoped(): void
    {
        $this->actingAs($this->teacher);
        Livewire::test(AtRiskStudents::class)
            ->assertCanSeeTableRecords([$this->student])
            ->assertCanNotSeeTableRecords([$this->outsider]);

        $mine = RiskAlert::query()->where('student_id', $this->student->id)->sole();
        $other = RiskAlert::query()->where('student_id', $this->outsider->id)->sole();
        Livewire::test(ListRiskAlerts::class)
            ->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$other])
            ->callTableAction('take', $mine)
            ->callTableAction('close', $mine, ['follow_up_note' => ''])->assertHasTableActionErrors(['follow_up_note'])
            ->callTableAction('close', $mine, ['follow_up_note' => 'Entretien réalisé'])->assertHasNoTableActionErrors();

        $mine->refresh();
        $this->assertSame(AlertStatus::Closed, $mine->status);
        $this->assertSame($this->teacher->id, $mine->handled_by);
    }

    public function test_responsable_cannot_delete_their_own_account(): void
    {
        $this->assertFalse($this->responsable->can('delete', $this->responsable));
        $this->assertTrue($this->responsable->can('delete', $this->teacher));
        $this->assertFalse($this->teacher->can('delete', User::factory()->create()));
    }

    public function test_links_use_https_behind_a_local_tunnel(): void
    {
        $server = ['HTTP_X_FORWARDED_PROTO' => 'https'];

        $this->call('GET', 'http://demo.example.com/login', server: $server + ['REMOTE_ADDR' => '127.0.0.1'])
            ->assertOk()->assertSee('https://demo.example.com/css/', false);

        // Un client distant ne peut pas imposer cet en-tête.
        $this->call('GET', 'http://demo.example.com/login', server: $server + ['REMOTE_ADDR' => '203.0.113.9'])
            ->assertOk()->assertDontSee('https://demo.example.com/css/', false);
    }
}
