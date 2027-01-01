<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\weapons2;

/**
 * The weapons used in a mode
 */
final readonly class RuleWeapons
{
    /**
     * @param list<WeaponEntry> $weapons
     */
    public function __construct(
        public int $player_count,
        public array $weapons,
    ) {
    }
}
