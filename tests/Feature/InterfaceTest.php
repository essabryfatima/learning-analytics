<?php

namespace Tests\Feature;

use App\Enums\ImportStatus;
use App\Exports\FullReportExport;
use App\Exports\RiskStudentsExport;
use App\Exports\SheetFromRows;
use App\Filament\Pages\AtRiskStudents;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\RiskRules;
use App\Filament\Resources\ImportBatchResource\Pages\ListImportBatches;
use App\Filament\Resources\SchoolClassResource\Pages\CreateSchoolClass;
use App\Filament\Resources\StudentResource\Pages\CreateStudent;
use App\Filament\Resources\StudentResource\Pages\StudentProfile;
use App\Filament\Widgets;
use App\Models\Grade;
use App\Models\ImportBatch;
use App\Models\RiskAssessment;
use App\Models\RiskRule;
use App\Models\RiskSetting;
use App\Models\Student;
use App\Services\Analytics\AnalyticsFilters;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\BuildsSchool;
use Tests\TestCase;

class InterfaceTest extends TestCase
{
    use BuildsSchool, RefreshDatabase;

    private Student $good;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildSchool();
        $this->good = $this->makeStudent('S002', $this->class);

        foreach ([60, 35, 5] as $i => $daysAgo) {
            $this->grade(10 - 4 * $i, $daysAgo);
            $this->grade(15, $daysAgo, student: $this->good);
        }
        foreach (range(1, 69, 2) as $daysAgo) {
            $this->login($daysAgo, $this->good);
        }
        $this->absence(10, 6);
        $this->absence(10, 7);
        $this->actingAs($this->responsable);
    }

    public function test_every_widget_renders_with_and_without_data(): void
    {
        $page = new Dashboard;

        foreach ([[], ['from' => '2020-01-01', 'to' => '2020-02-01'], ['module_id' => $this->module->id]] as $filters) {
            foreach ($page->getWidgets() as $widget) {
                Livewire::test($widget, ['filters' => $filters])->assertOk();
            }
            foreach ((new StudentProfile)->getWidgets() as $widget) {
                Livewire::test($widget, ['filters' => $filters, 'record' => $this->student])->assertOk();
            }
        }
    }

    public function test_kpis_follow_the_filters(): void
    {
        Livewire::test(Widgets\KpiOverview::class, ['filters' => []])->assertSee('10,50/20')->assertSee('2 étudiants suivis');
        Livewire::test(Widgets\KpiOverview::class, ['filters' => ['student_id' => $this->good->id]])->assertSee('15,00/20');
    }

    public function test_profile_explains_the_score_and_recommends_actions(): void
    {
        Livewire::test(Widgets\Student\RiskExplanation::class, ['filters' => [], 'record' => $this->student])
            ->assertSee('Risque élevé')
            ->assertSee('Recommandations pédagogiques')
            ->assertSee(RiskRule::query()->where('factor', 'average')->value('critical_recommendation'));
    }

    public function test_at_risk_list_filters_and_exports(): void
    {
        Livewire::test(AtRiskStudents::class)
            ->assertCanSeeTableRecords([$this->student])->assertCanNotSeeTableRecords([$this->good])
            ->filterTable('context', ['level' => 'tous'])
            ->assertCanSeeTableRecords([$this->student, $this->good], inOrder: true)
            ->sortTable('average', 'desc')
            ->assertCanSeeTableRecords([$this->good, $this->student], inOrder: true)
            ->callAction('csv')
            ->assertFileDownloaded('etudiants-a-risque-2026-12-10.csv');
    }

    public function test_full_report_contains_every_sheet(): void
    {
        $content = Excel::raw(new FullReportExport($this->responsable, new AnalyticsFilters), ExcelFormat::XLSX);
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $content);
        $book = IOFactory::load($path);
        unlink($path);

        $this->assertSame(['Synthèse', 'Classes', 'Étudiants', 'Alertes', 'Règles appliquées'], $book->getSheetNames());
        $this->assertSame('S001', $book->getSheetByName('Étudiants')->getCell('A2')->getValue());
    }

    public function test_exported_text_cannot_become_a_formula(): void
    {
        $csv = Excel::raw(new SheetFromRows('T', ['A', 'B'], [['=1+1', -2.5]]), ExcelFormat::CSV);

        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringContainsString('-2.5', $csv);
        $this->assertStringNotContainsString("'-2.5", $csv);
    }

    public function test_csv_uses_a_decimal_comma(): void
    {
        $analyses = app(AnalyticsService::class)->analyse($this->responsable, new AnalyticsFilters);

        $csv = Excel::raw(new RiskStudentsExport($analyses, decimalComma: true), ExcelFormat::CSV);

        $this->assertStringContainsString('"-4,35"', $csv); // tendance : de 10 à 2 en 55 jours
    }

    public function test_rules_can_be_simulated_then_saved(): void
    {
        $page = Livewire::test(RiskRules::class)
            ->set('data.settings.medium_threshold', 1)->set('data.settings.high_threshold', 2)
            ->callAction('simulate')->assertHasNoErrors();

        $this->assertSame(30, RiskSetting::current()->medium_threshold);
        $this->assertSame(0, RiskAssessment::query()->count());
        $this->assertNotNull($page->get('impact'));

        $page->callAction('save')->assertHasNoErrors();
        $this->assertSame(1, RiskSetting::current()->medium_threshold);
        $this->assertSame(2, RiskAssessment::query()->count());
    }

    public function test_inconsistent_rules_are_rejected(): void
    {
        Livewire::test(RiskRules::class)
            ->set('data.settings.high_threshold', 10)
            ->set('data.rules.average.critical_threshold', 15)
            ->set('data.rules.inactivity.critical_threshold', 3)
            ->callAction('save')
            ->assertHasErrors(['data.settings.high_threshold', 'data.rules.average.critical_threshold', 'data.rules.inactivity.critical_threshold']);

        $this->assertSame(8.0, RiskRule::query()->where('factor', 'average')->sole()->critical_threshold);
    }

    public function test_csv_is_imported_from_the_interface(): void
    {
        $file = UploadedFile::fake()->createWithContent('notes.csv', "matricule;module;evaluation;note;date\nS001;ALGO;Quiz;12,5;01/12/2026\nS001;ALGO;Quiz 2;50;01/12/2026\n");

        Livewire::test(ListImportBatches::class)
            ->callAction('import', ['type' => 'notes', 'file' => $file, 'dry_run' => false, 'evaluate' => true])
            ->assertHasNoActionErrors()->assertRedirect();

        $batch = ImportBatch::query()->sole();
        $this->assertSame(ImportStatus::Partial, $batch->status);
        $this->assertTrue(Grade::query()->where('label', 'Quiz')->exists());
        $this->get('/imports/'.$batch->id)->assertOk()->assertSee('Lignes rejetées');
    }

    public function test_teacher_cannot_forge_a_restricted_import_type(): void
    {
        $this->actingAs($this->teacher);
        $file = UploadedFile::fake()->createWithContent('c.csv', "matricule;date_connexion\nS001;01/12/2026 10:00\n");

        // Le type n'est pas proposé dans la liste ; une valeur forgée est refusée par le service.
        Livewire::test(ListImportBatches::class)
            ->mountAction('import')
            ->setActionData(['type' => 'connexions', 'file' => $file])
            ->call('callMountedAction')
            ->assertForbidden();
        $this->assertSame(0, ImportBatch::query()->count());
    }

    public function test_forms_validate_their_input(): void
    {
        Livewire::test(CreateStudent::class)
            ->fillForm(['student_number' => 'S001', 'last_name' => '', 'first_name' => 'A', 'email' => 'x'])
            ->call('create')
            ->assertHasFormErrors(['student_number' => 'unique', 'last_name' => 'required', 'email' => 'email', 'school_class_id' => 'required']);

        Livewire::test(CreateSchoolClass::class)
            ->fillForm(['code' => 'N1', 'name' => 'N', 'academic_year' => '2026', 'starts_on' => '2026-09-01', 'ends_on' => '2026-08-01'])
            ->call('create')->assertHasFormErrors(['academic_year', 'ends_on']);
    }

    public function test_dashboard_evaluation_action(): void
    {
        Livewire::test(Dashboard::class)->callAction('evaluate', ['date' => '2026-12-10'])->assertHasNoActionErrors();
        $this->assertSame(2, RiskAssessment::query()->count());

        $this->actingAs($this->teacher);
        Livewire::test(Dashboard::class)->assertActionHidden('evaluate');
    }
}
