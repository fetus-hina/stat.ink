<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\userStatCauseOfDeath;

use function strcasecmp;
use function usort;

/**
 * The number of deaths by a cause of death or by a group of them
 */
final readonly class DeathCount
{
    /**
     * @param string $name The translated name
     */
    public function __construct(
        public string $name,
        public int $count,
    ) {
    }

    /**
     * Orders by the count (descending) and then by the name
     *
     * @param list<self> $list
     * @return list<self>
     */
    public static function sort(array $list): array
    {
        usort(
            $list,
            static fn (self $a, self $b): int => $b->count <=> $a->count ?: strcasecmp($a->name, $b->name),
        );

        return $list;
    }
}
