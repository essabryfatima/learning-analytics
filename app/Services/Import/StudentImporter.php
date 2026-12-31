<?php

namespace App\Services\Import;

class StudentImporter extends RowImporter
{
    /** @var array<string, string> e-mail => matricule qui l'utilise */
    private ?array $emails = null;

    public static function columns(): array
    {
        return ['matricule' => true, 'nom' => true, 'prenom' => true, 'classe' => true, 'email' => false];
    }

    public static function examples(): array
    {
        return [['ETU001', 'Alami', 'Yassine', 'INFO-1', 'y.alami@example.com'], ['ETU002', 'Bennani', 'Salma', 'INFO-1', '']];
    }

    public function table(): string
    {
        return 'students';
    }

    public function uniqueBy(): array
    {
        return ['student_number'];
    }

    public function tracksBatch(): bool
    {
        return false;
    }

    public function map(RowParser $row): array
    {
        $number = $row->text('matricule', 30);
        $code = $row->text('classe', 30);
        $class = $code === null ? null
            : $this->directory->classes[mb_strtoupper($code)] ?? $row->fail('classe', 'Aucune classe avec ce code.');

        return [
            'student_number' => $number === null ? null : mb_strtoupper($number),
            'last_name' => $row->text('nom', 100),
            'first_name' => $row->text('prenom', 100),
            'school_class_id' => $class?->id,
            'email' => $this->email($row, $number),
        ];
    }

    /** Un e-mail pris par un autre étudiant doit être refusé ici, sinon l'upsert modifierait cet autre étudiant. */
    private function email(RowParser $row, ?string $number): ?string
    {
        $email = $row->text('email', 255, required: false);

        if ($email === null) {
            return null;
        }

        $email = mb_strtolower($email);

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $row->fail('email', 'Adresse e-mail invalide.');
        }

        if ($this->emails === null) {
            $this->emails = [];

            foreach ($this->directory->students as $key => $student) {
                if ($student->email) {
                    $this->emails[mb_strtolower($student->email)] = (string) $key;
                }
            }
        }

        $owner = $this->emails[$email] ??= mb_strtoupper((string) $number);

        return $owner === mb_strtoupper((string) $number)
            ? $email
            : $row->fail('email', "Adresse déjà utilisée par l'étudiant {$owner}.");
    }
}
