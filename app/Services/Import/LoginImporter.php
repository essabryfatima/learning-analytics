<?php

namespace App\Services\Import;

class LoginImporter extends RowImporter
{
    public static function columns(): array
    {
        return ['matricule' => true, 'date_connexion' => true, 'duree_minutes' => false];
    }

    public static function examples(): array
    {
        return [['ETU001', '20/10/2026 18:30', '45'], ['ETU002', '21/10/2026 09:05', '20']];
    }

    public function table(): string
    {
        return 'platform_logins';
    }

    public function uniqueBy(): array
    {
        return ['student_id', 'logged_in_at'];
    }

    public function map(RowParser $row): array
    {
        $student = $this->directory->student($row);
        $date = $row->dateTime('date_connexion');
        $this->directory->checkPeriod($row, 'date_connexion', $date, $student);
        $duration = $row->number('duree_minutes', 0, 1440, 0);

        return [
            'student_id' => $student?->id,
            'logged_in_at' => $date?->toDateTimeString(),
            'duration_minutes' => (int) round($duration ?? 0),
        ];
    }
}
