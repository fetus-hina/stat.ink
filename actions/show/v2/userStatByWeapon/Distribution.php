<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v2\userStatByWeapon;

use TypeError;
use app\components\helpers\TypeHelper;

/**
 * The distribution of a value (kills, deaths, ...) in the battles with a weapon
 *
 * The percentiles and the standard deviation keep the representation that the database returns, as
 * the widget shows them.
 */
final readonly class Distribution
{
    /**
     * @param int $count The battles that have the value
     * @param int|null $sum The total of the value, or null without such battles
     * @param int|float|numeric-string|null $p5
     * @param int|float|numeric-string|null $q1
     * @param int|float|numeric-string|null $q3
     * @param int|float|numeric-string|null $p95
     * @param int|float|numeric-string|null $sd
     */
    public function __construct(
        public int $count,
        public ?int $sum,
        public ?int $min,
        public ?int $max,
        public int|float|string|null $p5,
        public int|float|string|null $q1,
        public ?float $med,
        public int|float|string|null $q3,
        public int|float|string|null $p95,
        public ?float $avg,
        public int|float|string|null $sd,
    ) {
    }

    /**
     * Reads the columns of a value from a result row, such as "min_kill" for "kill"
     *
     * @param array<mixed> $row
     * @throws TypeError
     */
    public static function fromRow(array $row, string $name): self
    {
        return new self(
            count: TypeHelper::int($row["n_{$name}"]),
            sum: self::intOrNull($row["sum_{$name}"]),
            min: self::intOrNull($row["min_{$name}"]),
            max: self::intOrNull($row["max_{$name}"]),
            p5: TypeHelper::numericOrNull($row["p5_{$name}"]),
            q1: TypeHelper::numericOrNull($row["q1_{$name}"]),
            med: self::floatOrNull($row["med_{$name}"]),
            q3: TypeHelper::numericOrNull($row["q3_{$name}"]),
            p95: TypeHelper::numericOrNull($row["p95_{$name}"]),
            avg: self::floatOrNull($row["avg_{$name}"]),
            sd: TypeHelper::numericOrNull($row["sd_{$name}"]),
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

    /**
     * Unlike TypeHelper::floatOrNull(), throws TypeError for a value that is not null and not a number
     *
     * @throws TypeError
     */
    private static function floatOrNull(mixed $value): ?float
    {
        return $value === null ? null : TypeHelper::float($value);
    }
}
