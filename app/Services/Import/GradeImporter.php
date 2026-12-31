<?php

namespace App\Services\Import;

class GradeImporter extends RowImporter
{
    public static function columns(): array
    {
        return ['matricule' => true, 'module' => true, 'evaluation' => true, 'note' => true, 'coefficient' => false, 'date' => true];
    }

    public static function examples(): array
    {
        return [['ETU001', 'ALGO', 'Contrôle 1', '14,5', '1', '15/10/2026'], ['ETU002', 'ALGO', 'Contrôle 1', '9', '1', '15/10/2026']];
    }

    public function table(): string
    {
        return 'grades';
    }

    public function uniqueBy(): array
    {
        return ['student_id', 'module_id', 'label'];
    }

    public function map(RowParser $row): array
    {
        $student = $this->directory->student($row);
        $date = $row->date('date');
        $this->directory->checkPeriod($row, 'date', $date, $student);

        return [
            'student_id' => $student?->id,
            'module_id' => $this->directory->module($row, $student, $this->user),
            'label' => $row->text('evaluation', 100),
            'score' => $row->number('note', 0, 20),
            'coefficient' => $row->number('coefficient', 0.1, 20, 1),
            'graded_on' => $date?->toDateString(),
        ];
    }
}
