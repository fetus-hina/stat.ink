<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\weapons2;

/**
 * The stats of a mode, by weapon, sub weapon, special weapon, type and category
 */
final readonly class RuleStats
{
    /**
     * @param list<GroupStats> $sub
     * @param list<GroupStats> $special
     * @param list<GroupStats> $type
     * @param list<GroupStats> $category
     */
    public function __construct(
        public string $key,
        public string $name,
        public RuleWeapons $data,
        public array $sub,
        public array $special,
        public array $type,
        public array $category,
    ) {
    }
}
