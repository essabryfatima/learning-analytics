<?php

namespace App\Exports;

use App\Services\Analytics\StudentAnalysis;
use Illuminate\Support\Collection;

class RiskStudentsExport extends SheetFromRows
{
    /**
     * @param  Collection<int, StudentAnalysis>  $analyses
     * @param  bool  $decimalComma  pour un CSV ouvert avec Excel en français
     */
    public function __construct(Collection $analyses, bool $decimalComma = false)
    {
        parent::__construct('Étudiants', [
            'Matricule', 'Nom', 'Prénom', 'Classe', 'Niveau de risque', 'Score /100', 'Fiabilité (%)', 'Moyenne /20',
            'Assiduité (%)', 'Régularité connexions (%)', 'Tendance notes (pt/30 j)', 'Évolution connexions (%)',
            'Inactivité (jours)', 'Facteurs principaux', 'Recommandation prioritaire',
        ], $analyses->map(fn (StudentAnalysis $analysis) => array_map(
            fn ($value) => $decimalComma && is_float($value) ? str_replace('.', ',', (string) $value) : $value,
            self::row($analysis),
        ))->values()->all());
    }

    /** @return list<mixed> */
    private static function row(StudentAnalysis $a): array
    {
        return [
            $a->student->student_number, $a->student->last_name, $a->student->first_name, $a->student->schoolClass->code,
            $a->risk->level?->getLabel() ?? 'Non évalué', $a->risk->score, $a->risk->coverage,
            $a->indicators->average, $a->indicators->attendance, $a->indicators->loginRegularity,
            $a->indicators->gradeTrend, $a->indicators->loginChange, $a->indicators->inactivity,
            $a->risk->explanation(), $a->risk->triggeredFactors()[0]->recommendation ?? '',
        ];
    }
}
