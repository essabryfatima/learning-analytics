<?php

namespace App\Services\Analytics;

final class Statistics
{
    /**
     * Pente de la droite des moindres carrés.
     *
     * @param  array<int, array{0: int|float, 1: int|float}>  $points  couples (x, y)
     */
    public static function slope(array $points): ?float
    {
        $n = count($points);

        if ($n < 2) {
            return null;
        }

        $meanX = array_sum(array_column($points, 0)) / $n;
        $meanY = array_sum(array_column($points, 1)) / $n;
        $covariance = $variance = 0.0;

        foreach ($points as [$x, $y]) {
            $covariance += ($x - $meanX) * ($y - $meanY);
            $variance += ($x - $meanX) ** 2;
        }

        return $variance > 0 ? $covariance / $variance : null;
    }

    /**
     * @param  iterable<int|float|null>  $values  les valeurs nulles (non mesurées) sont ignorées
     */
    public static function mean(iterable $values): ?float
    {
        $known = [];

        foreach ($values as $value) {
            if ($value !== null) {
                $known[] = $value;
            }
        }

        return $known === [] ? null : array_sum($known) / count($known);
    }
}
