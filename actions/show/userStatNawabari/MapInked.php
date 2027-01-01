<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\userStatNawabari;

use function array_reverse;
use function count;

/**
 * The turf inked on a stage
 */
final readonly class MapInked
{
    /**
     * @param string $name The translated name
     * @param list<int> $inked The turf inked in each battle, newest first
     * @param array{}|array{pct5: float|null, pct50: float|null, pct95: float|null, avg: float|null} $stats
     *   The percentiles and the average, or an empty array without battles
     * @param int|float|null $avgInked The average of $inked, or null without battles
     */
    public function __construct(
        public string $key,
        public string $name,
        public ?int $area,
        public array $inked,
        public array $stats,
        public int|float|null $avgInked,
    ) {
    }

    /**
     * Returns the points of the chart, oldest first
     *
     * @return list<array{int, int}> The index (0 for the latest battle, -1 for the one before it, and so
     *   on) and the turf inked
     */
    public function chartPoints(): array
    {
        $count = count($this->inked);
        $points = [];
        foreach (array_reverse($this->inked) as $i => $inked) {
            $points[] = [$i - $count + 1, $inked];
        }

        return $points;
    }
}
