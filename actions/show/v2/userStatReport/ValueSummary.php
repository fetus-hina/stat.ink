<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v2\userStatReport;

use TypeError;
use app\components\helpers\TypeHelper;

/**
 * The summary of a value (kills, deaths, ...) in the battles of a report row
 *
 * The values keep the representation that the database returns, for the formatter. They are null
 * when no battle has the value.
 */
final readonly class ValueSummary
{
    /**
     * @param int|float|numeric-string|null $avg
     * @param int|float|numeric-string|null $min
     * @param int|float|numeric-string|null $max
     * @param int|float|numeric-string|null $median
     * @param int|float|numeric-string|null $mode
     */
    public function __construct(
        public int|float|string|null $avg,
        public int|float|string|null $min,
        public int|float|string|null $max,
        public int|float|string|null $median,
        public int|float|string|null $mode,
    ) {
    }

    /**
     * Reads the columns of a value from a result row, such as "avg_kill" for "kill"
     *
     * @param array<mixed> $row
     * @throws TypeError
     */
    public static function fromRow(array $row, string $name): self
    {
        return new self(
            avg: TypeHelper::numericOrNull($row["avg_{$name}"]),
            min: TypeHelper::numericOrNull($row["min_{$name}"]),
            max: TypeHelper::numericOrNull($row["max_{$name}"]),
            median: TypeHelper::numericOrNull($row["med_{$name}"]),
            mode: TypeHelper::numericOrNull($row["mod_{$name}"]),
        );
    }
}
