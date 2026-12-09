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
     * Returns the kills per death: 99.99 for kills without deaths, null without kills nor deaths
     */
    public static function fromCounts(int $kills, int $deaths): ?float
    {
        if ($deaths < 1) {
            return $kills < 1 ? null : 99.99;
        }

        return $kills / $deaths;
    }

    private function __construct()
    {
    }
}
