<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\userStatNawabari;

use function array_filter;
use function array_reverse;
use function array_slice;
use function count;

/**
 * A battle on the winning percentage chart
 *
 * The property names are those the chart script reads from the JSON.
 */
final readonly class WinPctPoint
{
    /**
     * @param int $index 0 for the latest battle, -1 for the one before it, and so on
     * @param int|float $totalWP The winning percentage of the battles up to this one
     * @param float|null $movingWP The winning percentage of the last 20 battles, or null before 20 battles
     * @param float|null $movingWP50 The winning percentage of the last 50 battles, or null before 50 battles
     */
    public function __construct(
        public int $index,
        public bool $is_win,
        public string $rule,
        public int|float $totalWP,
        public ?float $movingWP,
        public ?float $movingWP50,
    ) {
    }

    /**
     * Builds the points of the chart, oldest first
     *
     * @param list<bool> $results The results of the battles, newest first
     * @param string $rule The key of the mode of the battles
     * @return list<self>
     */
    public static function series(array $results, string $rule): array
    {
        $count = count($results);
        $oldestFirst = array_reverse($results);

        $points = [];
        $totalWin = 0;
        foreach ($oldestFirst as $i => $isWin) {
            if ($isWin) {
                ++$totalWin;
            }

            $points[] = new self(
                index: $i - $count + 1,
                is_win: $isWin,
                rule: $rule,
                totalWP: $totalWin * 100 / ($i + 1),
                movingWP: self::movingWinPct($oldestFirst, $i, 20),
                movingWP50: self::movingWinPct($oldestFirst, $i, 50),
            );
        }

        return $points;
    }

    /**
     * @param list<bool> $oldestFirst
     */
    private static function movingWinPct(array $oldestFirst, int $currentIndex, int $range): ?float
    {
        if ($currentIndex + 1 < $range) {
            return null;
        }

        $wins = count(array_filter(array_slice($oldestFirst, $currentIndex + 1 - $range, $range), static fn (bool $v): bool => $v));
        return $wins * 100 / $range;
    }
}
