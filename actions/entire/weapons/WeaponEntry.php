<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\weapons;

use app\actions\entire\KeyName;

/**
 * The stats of a weapon of Splatoon, with its sub weapon and special weapon
 *
 * The property names are those the view reads. The win % is a fraction, not a percentage.
 */
final readonly class WeaponEntry
{
    public function __construct(
        public KeyName $subweapon,
        public KeyName $special,
        public string $key,
        public string $name,
        public int $count,
        public ?float $avg_kill,
        public int $sum_kill,
        public ?float $avg_death,
        public int $sum_death,
        public ?float $kr,
        public ?float $wp,
        public int $win_count,
        public ?float $avg_inked,
    ) {
    }

    /**
     * The kill ratio, 99.99 without deaths, or null without kills nor deaths
     */
    public static function killRatio(int $kills, int $deaths): ?float
    {
        if ($deaths < 1) {
            return $kills < 1 ? null : 99.99;
        }

        return $kills / $deaths;
    }
}
