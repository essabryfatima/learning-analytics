<?php

namespace App\Services\Import;

use App\Imports\CsvRows;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

class CsvFileReader
{
    public const MAX_ROWS = 20000;

    /**
     * @return array<int, array<string, string>> lignes non vides, indexées par leur numéro dans le fichier
     */
    public function read(string $path): array
    {
        $content = (string) file_get_contents($path);

        if (trim($content) === '') {
            throw new ImportFileException('Le fichier est vide.');
        }

        if (str_contains($content, "\0")) {
            throw new ImportFileException("Ce fichier n'est pas un CSV. Depuis Excel : Enregistrer sous, puis « CSV UTF-8 ».");
        }

        // Excel en français produit souvent du Windows-1252.
        $encoding = mb_check_encoding($content, 'UTF-8') ? 'UTF-8' : 'Windows-1252';
        $sheet = Excel::toArray(new CsvRows($this->delimiter($content), $encoding), $path, null, ExcelFormat::CSV)[0] ?? [];

        if (count($sheet) > self::MAX_ROWS) {
            throw new ImportFileException('Le fichier dépasse '.number_format(self::MAX_ROWS, 0, ',', ' ').' lignes. Découpez-le.');
        }

        $rows = [];

        foreach ($sheet as $index => $row) {
            $row = array_map(fn ($value) => trim((string) $value), $row);

            if (implode('', $row) !== '') {
                $rows[$index + 2] = $row; // la ligne 1 contient les en-têtes
            }
        }

        if ($rows === []) {
            throw new ImportFileException('Le fichier ne contient aucune ligne de données.');
        }

        return $rows;
    }

    private function delimiter(string $content): string
    {
        $header = strtok($content, "\r\n");
        $counts = [];

        foreach ([';', ',', "\t", '|'] as $candidate) {
            $counts[$candidate] = substr_count($header, $candidate);
        }

        return array_search(max($counts), $counts, true);
    }
}
