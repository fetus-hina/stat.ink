<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\weapons;

/**
 * The stats of a mode of Splatoon, by weapon, sub weapon and special weapon
 */
final readonly class RuleStats
{
    /**
     * @param list<GroupStats> $sub
     * @param list<GroupStats> $special
     */
    public function __construct(
        public string $key,
        public string $name,
        public RuleWeapons $data,
        public array $sub,
        public array $special,
    ) {
    }
}
