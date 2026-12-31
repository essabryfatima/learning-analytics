<?php

namespace App\Services\Analytics;

final class Statistics
{
    /**
     * Pente commune des moindres carrés, chaque groupe étant centré sur sa propre moyenne.
     * Comparer un module à lui-même évite de confondre « module plus difficile » et « baisse ».
     *
     * @param  iterable<array<int, array{0: int|float, 1: int|float}>>  $groups  couples (x, y) par groupe
     */
    public static function pooledSlope(iterable $groups): ?float
    {
        $covariance = $variance = 0.0;

        foreach ($groups as $points) {
            $meanX = self::mean(array_column($points, 0));
            $meanY = self::mean(array_column($points, 1));

            foreach ($points as [$x, $y]) {
                $covariance += ($x - $meanX) * ($y - $meanY);
                $variance += ($x - $meanX) ** 2;
            }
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
