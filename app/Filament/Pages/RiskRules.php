<?php

namespace App\Filament\Pages;

use App\Enums\RiskFactor;
use App\Enums\RiskLevel;
use App\Models\RiskRule;
use App\Models\RiskSetting;
use App\Services\Analytics\AnalyticsFilters;
use App\Services\Analytics\AnalyticsService;
use App\Services\Risk\RiskConfiguration;
use App\Services\Risk\RiskEvaluationService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Paramétrage du score, avec simulation de l'impact avant enregistrement. */
class RiskRules extends Page
{
    protected static ?string $title = 'Règles de risque';

    protected static ?string $slug = 'regles-de-risque';

    protected static ?string $navigationGroup = 'Pilotage';

    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.risk-rules';

    public ?array $data = [];

    /** @var array<string, array{before: int, after: int}>|null */
    public ?array $impact = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->isResponsable() ?? false;
    }

    public function getSubheading(): string
    {
        return 'Score = Σ (poids × gravité) / Σ poids. La gravité va de 0 au seuil de début à 100 au seuil critique.';
    }

    public function mount(): void
    {
        $this->form->fill([
            'settings' => RiskSetting::current()->attributesToArray(),
            'rules' => RiskRule::query()->get()->mapWithKeys(fn (RiskRule $r) => [$r->factor->value => $r->attributesToArray()])->all(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Section::make('Niveaux et période')->columns(['sm' => 2, 'lg' => 5])->statePath('settings')->schema([
                $this->integer('medium_threshold', 'Risque moyen dès', 1, 98, '/100'),
                $this->integer('high_threshold', 'Risque élevé dès', 2, 100, '/100')->gt('medium_threshold')
                    ->validationMessages(['gt' => 'Doit être supérieur au seuil moyen.']),
                $this->integer('window_days', "Fenêtre d'analyse", 14, 365, 'jours'),
                $this->integer('min_active_days', 'Semaine active dès', 1, 7, 'jours connectés'),
                $this->integer('score_jump', 'Hausse rapide dès', 1, 100, 'points'),
                Grid::make(['lg' => 2])->schema([
                    Toggle::make('count_justified_absences')->label('Compter les absences justifiées'),
                    Toggle::make('vigilance_rule')->label('Un facteur critique impose au moins le niveau moyen'),
                ])->columnSpanFull(),
            ]),
            ...array_map(fn (RiskFactor $f) => $this->ruleSection($f), RiskFactor::cases()),
        ]);
    }

    private function ruleSection(RiskFactor $factor): Section
    {
        return Section::make($factor->getLabel())
            ->icon($factor->getIcon())
            ->description($factor->higherIsWorse() ? 'Plus la valeur monte, plus le risque augmente.' : 'Plus la valeur baisse, plus le risque augmente.')
            ->statePath("rules.{$factor->value}")
            ->collapsible()
            ->columns(['sm' => 2, 'lg' => 4])
            ->schema([
                Toggle::make('is_active')->label('Règle active')->inline(false),
                $this->integer('weight', 'Poids', 1, 100, null),
                $this->decimal('start_threshold', 'Début du risque', $factor),
                $this->decimal('critical_threshold', 'Seuil critique', $factor)
                    ->rule(fn (Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get, $factor) {
                        $start = $get('start_threshold');

                        if (is_numeric($start) && is_numeric($value)
                            && ($factor->higherIsWorse() ? $value <= $start : $value >= $start)) {
                            $fail('Doit être '.($factor->higherIsWorse() ? 'supérieur' : 'inférieur').' au début du risque.');
                        }
                    }),
                Textarea::make('recommendation')->label('Recommandation')->required()->maxLength(1000)->rows(2)->columnSpan(['sm' => 1, 'lg' => 2]),
                Textarea::make('critical_recommendation')->label('Recommandation si critique')->required()->maxLength(1000)->rows(2)->columnSpan(['sm' => 1, 'lg' => 2]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('simulate')->label("Simuler l'impact")->color('gray')->icon('heroicon-m-beaker')
                ->action(fn (AnalyticsService $service) => $this->simulate($service)),
            Action::make('save')->label('Enregistrer et réévaluer')->icon('heroicon-m-check')
                ->requiresConfirmation()
                ->modalDescription("Les nouvelles règles s'appliquent aux analyses et à l'évaluation du jour. Les évaluations passées ne changent pas.")
                ->action(fn (RiskEvaluationService $service) => $this->save($service)),
        ];
    }

    private function simulate(AnalyticsService $service): void
    {
        $state = $this->validState();
        $draft = RiskConfiguration::fromArrays($state['settings'], $state['rules']);
        $filters = new AnalyticsFilters;
        $before = $service->analyse(auth()->user(), $filters)->countBy(fn ($a) => $a->risk->level?->value ?? '');
        $after = $service->analyseWith(auth()->user(), $filters, $draft)->countBy(fn ($a) => $a->risk->level?->value ?? '');

        $this->impact = [];

        foreach (RiskLevel::cases() as $level) {
            $this->impact[$level->value] = ['before' => $before->get($level->value, 0), 'after' => $after->get($level->value, 0)];
        }
    }

    private function save(RiskEvaluationService $service): void
    {
        abort_unless(static::canAccess(), 403);
        $state = $this->validState();

        DB::transaction(function () use ($state) {
            RiskSetting::current()->update($state['settings']);

            foreach ($state['rules'] as $rule) {
                RiskRule::query()->where('factor', $rule['factor'])->firstOrFail()->update($rule);
            }
        });

        $summary = $service->evaluate();
        $this->impact = null;

        Notification::make()->success()->title('Règles enregistrées')
            ->body("{$summary['students']} étudiants réévalués, {$summary['alerts']} nouvelles alertes.")->send();
    }

    /** @return array{settings: array, rules: list<array>} */
    private function validState(): array
    {
        $state = $this->form->getState();
        $rules = [];

        foreach ($state['rules'] as $factor => $rule) {
            $rules[] = ['factor' => $factor] + $rule;
        }

        if (! array_filter($rules, fn (array $r) => $r['is_active'])) {
            Notification::make()->danger()->title('Activez au moins une règle.')->send();

            throw ValidationException::withMessages(['data.rules.average.is_active' => 'Activez au moins une règle.']);
        }

        return ['settings' => $state['settings'], 'rules' => $rules];
    }

    private function integer(string $name, string $label, int $min, int $max, ?string $suffix): TextInput
    {
        return TextInput::make($name)->label($label)->integer()->required()->minValue($min)->maxValue($max)->suffix($suffix);
    }

    private function decimal(string $name, string $label, RiskFactor $factor): TextInput
    {
        return TextInput::make($name)->label($label)->numeric()->required()->step(0.01)->minValue(-1000)->maxValue(1000)->suffix($factor->unit());
    }
}
