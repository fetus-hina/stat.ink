<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\salmon2Query;

use app\components\helpers\TypeHelper;

/**
 * The distribution of one value of the player (golden eggs, power eggs, rescues or deaths) over the Salmon Run jobs
 *
 * The values keep the representation of the database value, and are null when no job has the value.
 */
final readonly class Salmon2SummaryStats
{
    /**
     * @param int $avail The number of the jobs that have the value
     * @param int|float|numeric-string|null $avg
     * @param int|float|numeric-string|null $min
     * @param int|float|numeric-string|null $pct5
     * @param int|float|numeric-string|null $q1
     * @param int|float|numeric-string|null $median
     * @param int|float|numeric-string|null $q3
     * @param int|float|numeric-string|null $pct95
     * @param int|float|numeric-string|null $max
     * @param int|float|numeric-string|null $stddev
     */
    public function __construct(
        public int $avail,
        public ?int $total,
        public int|float|string|null $avg,
        public int|float|string|null $min,
        public int|float|string|null $pct5,
        public int|float|string|null $q1,
        public int|float|string|null $median,
        public int|float|string|null $q3,
        public int|float|string|null $pct95,
        public int|float|string|null $max,
        public int|float|string|null $stddev,
    ) {
    }

    /**
     * Reads the columns named "<stat>_<suffix>", such as "avg_golden" for the suffix "golden"
     *
     * @param array<mixed> $row
     */
    public static function fromRow(array $row, string $suffix): self
    {
        return new self(
            avail: TypeHelper::intOrNull($row["avail_{$suffix}"] ?? null) ?? 0,
            total: TypeHelper::intOrNull($row["total_{$suffix}"] ?? null),
            avg: TypeHelper::numericOrNull($row["avg_{$suffix}"] ?? null),
            min: TypeHelper::numericOrNull($row["min_{$suffix}"] ?? null),
            pct5: TypeHelper::numericOrNull($row["pct5_{$suffix}"] ?? null),
            q1: TypeHelper::numericOrNull($row["q1_4_{$suffix}"] ?? null),
            median: TypeHelper::numericOrNull($row["median_{$suffix}"] ?? null),
            q3: TypeHelper::numericOrNull($row["q3_4_{$suffix}"] ?? null),
            pct95: TypeHelper::numericOrNull($row["pct95_{$suffix}"] ?? null),
            max: TypeHelper::numericOrNull($row["max_{$suffix}"] ?? null),
            stddev: TypeHelper::numericOrNull($row["stddev_{$suffix}"] ?? null),
        );
    }
}
