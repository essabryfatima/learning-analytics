<?php

namespace App\Filament\Widgets\Student;

use App\Models\Grade;

class StudentModulesChart extends StudentChart
{
    protected static ?string $heading = 'Moyenne par module';

    protected static ?string $subheading = 'Comparée à la classe, sur 20';

    protected function chart(): array
    {
        $student = $this->averages([$this->record->id]);
        $class = $this->averages($this->classAnalyses()->keys()->all());

        return [
            'chart' => ['type' => 'bar', 'height' => 280],
            'series' => $student === [] ? [] : [
                ['name' => 'Étudiant', 'data' => array_values($student)],
                ['name' => 'Classe', 'data' => array_map(fn ($code) => $class[$code] ?? null, array_keys($student))],
            ],
            'colors' => $this->studentAndClassColors(),
            'xaxis' => ['categories' => array_keys($student)],
            'yaxis' => ['min' => 0, 'max' => 20, 'tickAmount' => 4, 'decimalsInFloat' => 0],
            'stroke' => ['show' => true, 'width' => 2, 'colors' => ['transparent']],
            'plotOptions' => ['bar' => ['columnWidth' => '55%', 'borderRadius' => 3, 'borderRadiusApplication' => 'end']],
        ];
    }

    /** @return array<string, float> */
    private function averages(array $ids): array
    {
        $context = $this->context();

        return Grade::query()
            ->join('modules', 'modules.id', '=', 'grades.module_id')
            ->whereIn('student_id', $ids)
            ->whereBetween('graded_on', [$context->from->toDateString(), $context->to->toDateString()])
            ->when($context->moduleId, fn ($q, $id) => $q->where('module_id', $id))
            ->groupBy('modules.code')->orderBy('modules.code')
            ->selectRaw('modules.code, ROUND(SUM(score * grades.coefficient) / SUM(grades.coefficient), 2) as average')
            ->toBase()->pluck('average', 'code')->map(fn ($v) => (float) $v)->all();
    }
}
