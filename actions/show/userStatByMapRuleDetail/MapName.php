<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\userStatByMapRuleDetail;

/**
 * The translated names of a stage
 */
final readonly class MapName
{
    public function __construct(
        public string $name,
        public string $short,
    ) {
    }

    /**
     * Orders by the name and then by the short name
     */
    public static function compare(self $a, self $b): int
    {
        return $a->name <=> $b->name ?: $a->short <=> $b->short;
    }
}
