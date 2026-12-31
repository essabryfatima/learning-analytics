<?php

namespace App\Services\Import;

class AbsenceImporter extends RowImporter
{
    public static function columns(): array
    {
        return ['matricule' => true, 'module' => true, 'date' => true, 'heures' => true, 'justifiee' => false];
    }

    public static function examples(): array
    {
        return [['ETU001', 'ALGO', '20/10/2026', '2', 'non'], ['ETU002', 'ALGO', '20/10/2026', '1,5', 'oui']];
    }

    public function table(): string
    {
        return 'absences';
    }

    public function uniqueBy(): array
    {
        return ['student_id', 'module_id', 'absent_on'];
    }

    public function map(RowParser $row): array
    {
        $student = $this->directory->student($row);
        $date = $row->date('date');
        $this->directory->checkPeriod($row, 'date', $date, $student);

        return [
            'student_id' => $student?->id,
            'module_id' => $this->directory->module($row, $student, $this->user),
            'absent_on' => $date?->toDateString(),
            'hours' => $row->number('heures', 0.25, 10),
            'is_justified' => $row->boolean('justifiee'),
        ];
    }
}
