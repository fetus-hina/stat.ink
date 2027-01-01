<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use function clamp;

/**
 * The kill ratio (kills per death) shown in the stats
 */
final class KillRatio
{
    /**
     * The kill ratio of kills without deaths, a finite number that stands in for infinity
     *
     * INF cannot be written to JSON nor to a NUMERIC column. It is also the cap of every kill ratio, the
     * largest value of NUMERIC(4,2) that the battles keep, so that no ratio sorts after kills without deaths.
     */
    public const float INFINITY = 99.99;

    /**
     * Returns the kills per death, up to INFINITY: INFINITY for kills without deaths, null without kills nor deaths
     */
    public static function fromCounts(int $kills, int $deaths): ?float
    {
        if ($deaths < 1) {
            return $kills < 1 ? null : self::INFINITY;
        }

        return self::cap($kills / $deaths);
    }

    /**
     * Returns the kills per death from the averages of a battle, with the same rule as fromCounts()
     */
    public static function fromAverages(float $avgKills, float $avgDeaths): ?float
    {
        if ($avgDeaths <= 0.0) {
            return $avgKills <= 0.0 ? null : self::INFINITY;
        }

        return self::cap($avgKills / $avgDeaths);
    }

    private static function cap(int|float $ratio): float
    {
        return clamp($ratio, 0.0, self::INFINITY);
    }

    private function __construct()
    {
    }
}
