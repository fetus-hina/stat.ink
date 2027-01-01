<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats\dailyReport;

use app\components\helpers\TypeHelper;

/**
 * The statistics of a column of battle3 (kills, deaths, ...) in a group of battles
 */
final readonly class ColumnStats
{
    /**
     * @param float|null $mod The mode (the most frequent value)
     * @param float|null $sd The population standard deviation
     */
    public function __construct(
        public ?float $avg,
        public ?float $min,
        public ?float $max,
        public ?float $med,
        public ?float $mod,
        public ?float $sd,
    ) {
    }

    /**
     * @param array<mixed> $row A row of the query, with the columns avg_{column}, min_{column} and so on
     */
    public static function fromRow(array $row, string $column): self
    {
        return new self(
            avg: TypeHelper::floatOrNull($row["avg_{$column}"] ?? null),
            min: TypeHelper::floatOrNull($row["min_{$column}"] ?? null),
            max: TypeHelper::floatOrNull($row["max_{$column}"] ?? null),
            med: TypeHelper::floatOrNull($row["med_{$column}"] ?? null),
            mod: TypeHelper::floatOrNull($row["mod_{$column}"] ?? null),
            sd: TypeHelper::floatOrNull($row["sd_{$column}"] ?? null),
        );
    }
}
