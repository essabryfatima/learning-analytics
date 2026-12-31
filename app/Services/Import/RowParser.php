<?php

namespace App\Services\Import;

use Carbon\CarbonImmutable;

/** Convertit les cellules d'une ligne et accumule les erreurs au lieu de s'arrêter à la première. */
class RowParser
{
    /** @var list<array{column: ?string, value: ?string, message: string}> */
    private array $errors = [];

    /** @param  array<string, string>  $row */
    public function __construct(private readonly array $row) {}

    /** @return list<array{column: ?string, value: ?string, message: string}> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function fail(?string $column, string $message): null
    {
        $this->errors[] = [
            'column' => $column,
            'value' => $column === null ? null : mb_substr($this->raw($column), 0, 255),
            'message' => mb_substr($message, 0, 255),
        ];

        return null;
    }

    public function raw(string $column): string
    {
        return $this->row[$column] ?? '';
    }

    public function text(string $column, int $max, bool $required = true): ?string
    {
        $value = $this->raw($column);

        if ($value === '') {
            return $required ? $this->fail($column, 'Valeur obligatoire manquante.') : null;
        }

        return mb_strlen($value) > $max ? $this->fail($column, "Texte trop long ({$max} caractères maximum).") : $value;
    }

    public function number(string $column, float $min, float $max, ?float $default = null): ?float
    {
        $value = str_replace([' ', "\u{00A0}", ','], ['', '', '.'], $this->raw($column));

        if ($value === '') {
            return $default ?? $this->fail($column, 'Valeur obligatoire manquante.');
        }

        if (! preg_match('/^-?\d+(\.\d+)?$/', $value)) {
            return $this->fail($column, 'Nombre invalide.');
        }

        return $value < $min || $value > $max
            ? $this->fail($column, "Valeur hors limites (de {$min} à {$max}).")
            : (float) $value;
    }

    public function boolean(string $column): ?bool
    {
        return match (mb_strtolower($this->raw($column))) {
            '', 'non', 'n', '0', 'faux', 'false' => false,
            'oui', 'o', '1', 'vrai', 'true' => true,
            default => $this->fail($column, 'Répondre par « oui » ou « non ».'),
        };
    }

    public function date(string $column): ?CarbonImmutable
    {
        return $this->parseDate($column, ['d/m/Y', 'Y-m-d', 'd-m-Y'], 'JJ/MM/AAAA ou AAAA-MM-JJ')?->startOfDay();
    }

    public function dateTime(string $column): ?CarbonImmutable
    {
        return $this->parseDate($column, [
            'd/m/Y H:i', 'd/m/Y H:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s', 'Y-m-d\TH:i', 'Y-m-d\TH:i:s',
        ], 'JJ/MM/AAAA HH:MM ou AAAA-MM-JJ HH:MM');
    }

    private function parseDate(string $column, array $formats, string $expected): ?CarbonImmutable
    {
        $value = $this->raw($column);

        if ($value === '') {
            return $this->fail($column, 'Valeur obligatoire manquante.');
        }

        foreach ($formats as $format) {
            // La comparaison inverse écarte les dates impossibles comme le 31/02.
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $value);

            if ($date && $date->format($format) === $value) {
                $date = CarbonImmutable::parse($date->format('Y-m-d H:i:s'));

                return $date->isFuture() ? $this->fail($column, 'La date est dans le futur.') : $date;
            }
        }

        return $this->fail($column, "Date invalide. Format attendu : {$expected}.");
    }
}
