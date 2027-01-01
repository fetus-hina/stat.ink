<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\weapons2;

use function array_column;
use function array_map;
use function array_sum;
use function max;
use function min;
use function pow;
use function sqrt;

/**
 * How many battles a weapon had with each count of kills, deaths, specials or assists
 */
final readonly class Distribution
{
    /**
     * @param list<array{times: int, battles: int}> $rows Sorted by the count
     */
    public function __construct(
        public array $rows,
    ) {
    }

    public function battles(): int
    {
        return array_sum(array_column($this->rows, 'battles'));
    }

    /**
     * The sum of the counts of all the battles
     */
    public function total(): int
    {
        return array_sum(array_map(
            static fn (array $row): int => $row['battles'] * $row['times'],
            $this->rows,
        ));
    }

    /**
     * The average count, an int when it divides evenly
     */
    public function average(): int|float|null
    {
        $battles = $this->battles();
        return $battles > 0 ? $this->total() / $battles : null;
    }

    /**
     * The standard deviation of the counts
     */
    public function stddev(): ?float
    {
        $battles = $this->battles();
        $average = $this->average();
        if ($battles < 1 || $average === null) {
            return null;
        }

        return sqrt(
            array_sum(array_map(
                static fn (array $row): float|int => pow($row['times'] - $average, 2) * $row['battles'],
                $this->rows,
            )) / $battles,
        );
    }

    public function min(): ?int
    {
        $times = array_column($this->rows, 'times');
        return $times !== [] ? min($times) : null;
    }

    public function max(): ?int
    {
        $times = array_column($this->rows, 'times');
        return $times !== [] ? max($times) : null;
    }

    /**
     * The count of the nth battle (from 1) in the order of the counts
     */
    public function quantile(int $nth): ?int
    {
        foreach ($this->rows as $row) {
            if ($nth < 1) {
                break;
            }

            if ($nth <= $row['battles']) {
                return $row['times'];
            }

            $nth -= $row['battles'];
        }

        return null;
    }
}
