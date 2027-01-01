<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v2\userStatSplatfest;

use TypeError;
use app\components\helpers\TypeHelper;

/**
 * The statistics of a value (kills, deaths or turf inked) in the Splatfest battles of a user
 *
 * The percentiles and the standard deviation keep the representation that the database returns, as
 * the widget shows them.
 */
final readonly class ValueStats
{
    /**
     * @param int|float|numeric-string|null $median
     * @param int|float|numeric-string|null $q1
     * @param int|float|numeric-string|null $q3
     * @param int|float|numeric-string|null $pct5
     * @param int|float|numeric-string|null $pct95
     * @param int|float|numeric-string|null $stddev
     */
    public function __construct(
        public ?int $total,
        public ?int $min,
        public ?int $max,
        public int|float|string|null $median,
        public int|float|string|null $q1,
        public int|float|string|null $q3,
        public int|float|string|null $pct5,
        public int|float|string|null $pct95,
        public int|float|string|null $stddev,
    ) {
    }

    /**
     * Reads the columns of a value from a result row, such as "total_kill" for "kill"
     *
     * @param array<mixed> $row
     * @throws TypeError
     */
    public static function fromRow(array $row, string $name): self
    {
        return new self(
            total: self::intOrNull($row["total_{$name}"]),
            min: self::intOrNull($row["min_{$name}"]),
            max: self::intOrNull($row["max_{$name}"]),
            median: TypeHelper::numericOrNull($row["median_{$name}"]),
            q1: TypeHelper::numericOrNull($row["q1_4_{$name}"]),
            q3: TypeHelper::numericOrNull($row["q3_4_{$name}"]),
            pct5: TypeHelper::numericOrNull($row["pct5_{$name}"]),
            pct95: TypeHelper::numericOrNull($row["pct95_{$name}"]),
            stddev: TypeHelper::numericOrNull($row["stddev_{$name}"]),
        );
    }

    /**
     * Unlike TypeHelper::intOrNull(), throws TypeError for a value that is not null and not an integer
     *
     * @throws TypeError
     */
    private static function intOrNull(mixed $value): ?int
    {
        return $value === null ? null : TypeHelper::int($value);
    }
}
