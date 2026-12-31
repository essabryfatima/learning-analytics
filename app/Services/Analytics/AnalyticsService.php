<?php

namespace App\Services\Analytics;

use App\Models\Student;
use App\Models\User;
use App\Services\Risk\RiskConfiguration;
use App\Services\Risk\RiskScorer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Point d'entrée des écrans : applique le périmètre de l'utilisateur puis les filtres. */
class AnalyticsService
{
    /** @var array<string, Collection<int, StudentAnalysis>> résultats de la requête HTTP en cours */
    private array $memo = [];

    private ?RiskConfiguration $config = null;

    public function __construct(
        private readonly IndicatorCalculator $calculator,
        private readonly RiskScorer $scorer,
    ) {}

    public function config(): RiskConfiguration
    {
        return $this->config ??= RiskConfiguration::fromDatabase();
    }

    /** À appeler après un import, un recalcul ou un changement de règles. */
    public function flush(): void
    {
        $this->memo = [];
        $this->config = null;
    }

    /** @return Collection<int, StudentAnalysis> indexée par étudiant, risque décroissant */
    public function analyse(User $user, AnalyticsFilters $filters): Collection
    {
        return $this->memo[$user->id.'|'.$filters->key()] ??= $this->analyseWith($user, $filters, $this->config());
    }

    /** Même analyse avec des règles non enregistrées (simulation). */
    public function analyseWith(User $user, AnalyticsFilters $filters, RiskConfiguration $config): Collection
    {
        $students = $this->students($user, $filters)->with('schoolClass')->get();
        $indicators = $this->calculator->calculate($students, $filters->context($config->windowDays), $config);

        return $students
            ->map(fn (Student $student) => new StudentAnalysis(
                $student,
                $indicators[$student->id],
                $this->scorer->score($indicators[$student->id], $config),
            ))
            ->sortBy([
                fn (StudentAnalysis $a, StudentAnalysis $b) => ($b->risk->level?->rank() ?? -1) <=> ($a->risk->level?->rank() ?? -1),
                fn (StudentAnalysis $a, StudentAnalysis $b) => ($b->risk->score ?? -1) <=> ($a->risk->score ?? -1),
            ])
            ->keyBy(fn (StudentAnalysis $a) => $a->student->id);
    }

    /** @return Builder<Student> */
    public function students(User $user, AnalyticsFilters $filters): Builder
    {
        return Student::query()
            ->visibleTo($user)
            ->when($filters->classId, fn (Builder $q, int $id) => $q->where('school_class_id', $id))
            ->when($filters->studentId, fn (Builder $q, int $id) => $q->whereKey($id))
            ->when($filters->moduleId, fn (Builder $q, int $id) => $q->whereHas(
                'schoolClass.teachings', fn (Builder $t) => $t->where('module_id', $id),
            ));
    }
}
