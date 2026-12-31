<?php

namespace App\Exports;

use App\Filament\Support\ExportName;
use App\Services\Analytics\AnalysisContext;
use App\Services\Analytics\StudentAnalysis;
use App\Services\Risk\FactorResult;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Dossier d'un étudiant, limité à la période et au module choisis sur sa fiche. */
class StudentReportExport implements WithMultipleSheets
{
    public function __construct(private readonly StudentAnalysis $analysis, private readonly AnalysisContext $context) {}

    public function sheets(): array
    {
        $student = $this->analysis->student;
        $risk = $this->analysis->risk;
        $dates = [$this->context->from->toDateString(), $this->context->to->toDateString()];
        $forModule = fn ($q, int $id) => $q->where('module_id', $id);

        return [
            new SheetFromRows('Synthèse', ['Élément', 'Valeur'], [
                ['Étudiant', $student->full_name],
                ['Matricule', $student->student_number],
                ['Classe', $student->schoolClass->code],
                ['Nature des données', ExportName::isDemo() ? 'DÉMONSTRATION : données fictives' : "Données importées dans l'application"],
                ['Période', $this->context->from->format('d/m/Y').' au '.$this->context->to->format('d/m/Y')],
                ['Niveau de risque', $risk->level?->getLabel() ?? 'Non évalué'],
                ['Score /100', $risk->score],
                ['Fiabilité (%)', $risk->coverage],
            ]),
            new SheetFromRows('Facteurs', ['Facteur', 'Valeur mesurée', 'Début du risque', 'Seuil critique', 'Poids', 'Gravité /100', 'Points ajoutés au score', 'Recommandation'],
                array_map(fn (FactorResult $f) => [
                    $f->factor->getLabel(), $f->factor->format($f->value), $f->start, $f->critical, $f->weight,
                    $f->severity, $f->contribution, $f->recommendation ?? '',
                ], $risk->factors)),
            new SheetFromRows('Notes', ['Date', 'Module', 'Évaluation', 'Note /20', 'Coefficient'],
                $student->grades()->with('module')->whereBetween('graded_on', $dates)
                    ->when($this->context->moduleId, $forModule)->orderBy('graded_on')->get()
                    ->map(fn ($g) => [$g->graded_on->format('d/m/Y'), $g->module->name, $g->label, $g->score, $g->coefficient])->all()),
            new SheetFromRows('Absences', ['Date', 'Module', 'Heures', 'Justifiée'],
                $student->absences()->with('module')->whereBetween('absent_on', $dates)
                    ->when($this->context->moduleId, $forModule)->orderBy('absent_on')->get()
                    ->map(fn ($a) => [$a->absent_on->format('d/m/Y'), $a->module->name, $a->hours, $a->is_justified ? 'Oui' : 'Non'])->all()),
            new SheetFromRows('Historique du risque', ['Date', 'Score /100', 'Niveau', 'Fiabilité (%)'],
                $student->assessments()->whereBetween('assessed_on', $dates)->orderBy('assessed_on')->get()
                    ->map(fn ($a) => [$a->assessed_on->format('d/m/Y'), $a->score, $a->level?->getLabel() ?? 'Non évalué', $a->coverage])->all()),
        ];
    }
}
