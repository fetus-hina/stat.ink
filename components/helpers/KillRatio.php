<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

/**
 * The kill ratio (kills per death) shown in the stats
 */
final class KillRatio
{
    /**
     * The kill ratio of kills without deaths, a finite number that stands in for infinity
     *
     * INF cannot be written to JSON nor to a NUMERIC column; no real battle reaches this value,
     * so it still sorts after the others.
     */
    public const float INFINITY = 99.99;

    /**
     * Returns the kills per death: INFINITY for kills without deaths, null without kills nor deaths
     */
    public static function fromCounts(int $kills, int $deaths): ?float
    {
        if ($deaths < 1) {
            return $kills < 1 ? null : self::INFINITY;
        }

        return $kills / $deaths;
    }

    /**
     * Returns the kills per death from the averages of a battle, with the same rule as fromCounts()
     */
    public static function fromAverages(float $avgKills, float $avgDeaths): ?float
    {
        if ($avgDeaths <= 0.0) {
            return $avgKills <= 0.0 ? null : self::INFINITY;
        }

        return $avgKills / $avgDeaths;
    }

    private function __construct()
    {
    }
}
