<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

/**
 * The win rate (wins per battle) shown in the stats
 */
final class WinRate
{
    /**
     * Returns the wins per battle, or null without battles
     */
    public static function fromCounts(int $wins, int $battles): ?float
    {
        return $battles > 0 ? $wins / $battles : null;
    }

    private function __construct()
    {
    }
}
