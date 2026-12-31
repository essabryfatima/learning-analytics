<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

/**
 * Lecture brute d'un CSV avec Laravel Excel. Toutes les cellules restent du texte :
 * un matricule « 00123 » ou « 12E5 » ne doit pas devenir un nombre.
 */
class CsvRows extends StringValueBinder implements WithCustomCsvSettings, WithCustomValueBinder, WithHeadingRow
{
    public function __construct(private readonly string $delimiter, private readonly string $encoding) {}

    public function getCsvSettings(): array
    {
        return ['delimiter' => $this->delimiter, 'input_encoding' => $this->encoding];
    }
}
