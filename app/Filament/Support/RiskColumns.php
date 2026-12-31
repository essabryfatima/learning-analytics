<?php

namespace App\Filament\Support;

use App\Enums\RiskFactor;
use App\Filament\Resources\StudentResource;
use App\Models\Student;
use App\Services\Analytics\StudentAnalysis;
use Closure;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Colonnes d'une table d'étudiants dont les valeurs viennent du moteur d'analyse, pas de la base. */
class RiskColumns
{
    /**
     * @param  Closure(): Collection<int, StudentAnalysis>  $analyses
     * @return list<TextColumn>
     */
    public static function make(Closure $analyses): array
    {
        $sortable = fn (Closure $value) => fn (Builder $query, string $direction) => self::order(
            $query,
            $analyses()->sortBy(fn (StudentAnalysis $a) => $value($a) ?? -INF, descending: $direction === 'desc')->keys()->all(),
        );
        $indicator = fn (RiskFactor $factor, string $label) => TextColumn::make($factor->value)
            ->label($label)
            ->state(fn (Student $record) => $factor->format($analyses()[$record->id]->indicators->value($factor)))
            ->alignEnd()
            ->sortable(query: $sortable(fn (StudentAnalysis $a) => $a->indicators->value($factor)));

        return [
            TextColumn::make('last_name')
                ->label('Étudiant')
                ->state(fn (Student $record) => $record->full_name)
                ->description(fn (Student $record) => $record->student_number)
                ->searchable(['last_name', 'first_name', 'student_number'])
                ->weight('medium'),
            TextColumn::make('schoolClass.code')->label('Classe'),
            TextColumn::make('risk_level')
                ->label('Niveau')
                ->badge()
                ->state(fn (Student $record) => $analyses()[$record->id]->risk->level ?? 'Non évalué')
                ->extraAttributes(['class' => 'la-niveau']),
            TextColumn::make('risk_score')
                ->label('Score')
                ->state(fn (Student $record) => self::score($analyses()[$record->id]->risk->score))
                ->weight('semibold')
                ->extraAttributes(fn (Student $record) => self::gauge($analyses()[$record->id])) // jauge animée sous le score
                ->alignEnd()
                ->sortable(query: $sortable(fn (StudentAnalysis $a) => $a->risk->score)),
            $indicator(RiskFactor::Average, 'Moyenne'),
            $indicator(RiskFactor::Attendance, 'Assiduité'),
            TextColumn::make('explanation')
                ->label('Facteurs principaux')
                ->state(fn (Student $record) => $analyses()[$record->id]->risk->explanation())
                ->wrap()
                ->size('sm')
                ->extraAttributes(['style' => 'min-width:16rem']),
        ];
    }

    /** @return array<string, string> */
    private static function gauge(StudentAnalysis $analysis): array
    {
        return $analysis->risk->score === null ? [] : [
            'class' => 'la-jauge',
            'style' => '--part:'.round($analysis->risk->score, 1).';--teinte:'.($analysis->risk->level?->hex() ?? '#7f8bbd'),
        ];
    }

    public static function viewAction(): Action
    {
        return Action::make('view')
            ->label('Fiche')
            ->icon('heroicon-m-arrow-right')
            ->iconPosition('after')
            ->url(fn (Student $record) => StudentResource::getUrl('view', ['record' => $record]));
    }

    /**
     * Restreint la requête aux étudiants analysés.
     *
     * @param  Collection<int, StudentAnalysis>  $analyses
     */
    public static function query(Collection $analyses): Builder
    {
        return Student::query()->with('schoolClass')->whereKey($analyses->keys()->all());
    }

    /** @param  list<int>  $ids  identifiants internes, déjà triés */
    public static function order(Builder $query, array $ids): Builder
    {
        if ($ids === []) {
            return $query;
        }

        return $query->orderByRaw('FIELD(students.id, '.implode(',', array_map('intval', $ids)).')');
    }

    public static function score(?float $score): string
    {
        return $score === null ? '—' : number_format($score, 1, ',', ' ');
    }
}
