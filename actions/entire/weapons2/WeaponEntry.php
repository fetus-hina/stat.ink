<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\weapons2;

use app\actions\entire\KeyName;

/**
 * The stats of a weapon, with its sub weapon, special weapon, type and category
 *
 * The property names follow the columns of the stats query, which the view reads.
 */
final readonly class WeaponEntry
{
    public function __construct(
        public KeyName $subweapon,
        public KeyName $special,
        public KeyName $type,
        public KeyName $category,
        public string $key,
        public string $name,
        public int $count,
        public float $avg_kill,
        public int $sum_kill,
        public float $kill_per_min,
        public float $avg_death,
        public int $sum_death,
        public float $death_per_min,
        public ?float $kill_ratio,
        public float $wp,
        public int $win_count,
        public float $avg_inked,
        public float $inked_per_min,
        public float $avg_special,
        public float $special_per_min,
        public int $sum_special,
        public ?float $ink_performance,
    ) {
    }

    /**
     * The inking performance, avg_inked / (9 * (20 - avg_death))
     *
     * Null without deaths, and from 20 deaths, where the formula is not defined.
     *
     * @see https://twitter.com/splatoon_weapon/status/958523893878149121
     */
    public static function inkPerformance(float $avgInked, float $avgDeath): ?float
    {
        $denominator = 9 * (20 - $avgDeath);
        return $avgDeath === 0.0 || $denominator <= 0
            ? null
            : $avgInked / $denominator;
    }
}
