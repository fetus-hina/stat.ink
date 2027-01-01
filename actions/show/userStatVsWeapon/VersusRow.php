<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\userStatVsWeapon;

use function strcasecmp;

/**
 * The battles against an enemy weapon, sub weapon or special weapon, and the deaths by it
 *
 * A death reason that is not a weapon has only the deaths. The property names are those the view
 * reads.
 */
final class VersusRow
{
    public ?int $battles = null;
    public ?int $wins = null;
    public ?int $deaths = null;
    public int|float|null $win_pct = null;
    public int|float|null $deaths_per_game = null;

    /**
     * @param string|null $sub_name The untranslated name of the sub weapon of a weapon
     * @param string|null $special_name The untranslated name of the special weapon of a weapon
     */
    public function __construct(
        public string $weapon_key,
        public string $weapon_name,
        public ?string $sub_name = null,
        public ?string $special_name = null,
    ) {
    }

    /**
     * Sets the win % and the deaths per battle from the counts
     */
    public function updateRates(): void
    {
        $hasBattles = $this->battles !== null && $this->battles > 0;
        $this->win_pct = $hasBattles && $this->wins !== null
            ? 100 * $this->wins / $this->battles
            : null;
        $this->deaths_per_game = $hasBattles && $this->deaths !== null
            ? $this->deaths / $this->battles
            : null;
    }

    /**
     * Orders by the win % (descending, rows without it last) and then by the name
     */
    public static function compare(self $a, self $b): int
    {
        if ($a->win_pct === null || $b->win_pct === null) {
            return ($a->win_pct === null) <=> ($b->win_pct === null)
                ?: strcasecmp($a->weapon_name, $b->weapon_name);
        }

        return $b->win_pct <=> $a->win_pct
            ?: strcasecmp($a->weapon_name, $b->weapon_name);
    }
}
