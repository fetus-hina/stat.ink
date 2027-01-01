<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\salmon\v3\stats\schedule;

use app\components\helpers\TypeHelper;

/**
 * The maximum, total, average and standard deviation of one value of the Salmon Run jobs of Splatoon 3
 *
 * They are null when no job has the value, or when the query does not aggregate them (no maximum of the rescues).
 */
final readonly class Salmon3SummaryStats
{
    public function __construct(
        public ?int $max,
        public ?int $total,
        public ?float $avg,
        public ?float $sd,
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
            max: TypeHelper::intOrNull($row["max_{$suffix}"] ?? null),
            total: TypeHelper::intOrNull($row["total_{$suffix}"] ?? null),
            avg: TypeHelper::floatOrNull($row["avg_{$suffix}"] ?? null),
            sd: TypeHelper::floatOrNull($row["sd_{$suffix}"] ?? null),
        );
    }
}
