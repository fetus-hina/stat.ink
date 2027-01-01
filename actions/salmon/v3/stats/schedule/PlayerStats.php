<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\salmon\v3\stats\schedule;

use TypeError;
use app\components\helpers\TypeHelper;

/**
 * The jobs of a user with a player, in a schedule or in all schedules
 *
 * The averages keep the representation of the database (a numeric string), so that the formatter shows them as they are.
 */
final readonly class PlayerStats
{
    /**
     * @param int $waves The waves played; 0 when no wave is known
     * @param int|float|numeric-string|null $maxDangerRate
     * @param int|float|numeric-string|null $clearDangerRate
     * @param int|float|numeric-string|null $avgGoldenResult
     * @param int|float|numeric-string|null $maxGoldenResult
     * @param int|float|numeric-string|null $avgGolden
     * @param int|float|numeric-string|null $avgRescue
     * @param int|float|numeric-string|null $avgRescued
     * @param int|float|numeric-string|null $avgBoss
     */
    public function __construct(
        public string $name,
        public string $number,
        public int $jobs,
        public int $cleared,
        public int $waves,
        public int|float|string|null $maxDangerRate,
        public int|float|string|null $clearDangerRate,
        public ?int $totalGoldenResult,
        public int|float|string|null $avgGoldenResult,
        public int|float|string|null $maxGoldenResult,
        public ?int $totalGolden,
        public int|float|string|null $avgGolden,
        public ?int $maxGolden,
        public ?int $totalRescue,
        public int|float|string|null $avgRescue,
        public ?int $totalRescued,
        public int|float|string|null $avgRescued,
        public ?int $totalBoss,
        public int|float|string|null $avgBoss,
    ) {
    }

    /**
     * @param array<mixed> $row A row of the query
     * @throws TypeError
     */
    public static function fromRow(array $row): self
    {
        return new self(
            name: TypeHelper::string($row['name'] ?? null),
            number: TypeHelper::string($row['number'] ?? null),
            jobs: TypeHelper::int($row['jobs'] ?? null),
            cleared: TypeHelper::int($row['cleared'] ?? null),
            // The sum is null when no wave is known
            waves: (int)TypeHelper::numericOrNull($row['waves'] ?? null),
            maxDangerRate: TypeHelper::numericOrNull($row['max_danger_rate'] ?? null),
            clearDangerRate: TypeHelper::numericOrNull($row['clear_danger_rate'] ?? null),
            totalGoldenResult: TypeHelper::intOrNull($row['total_golden_result'] ?? null),
            avgGoldenResult: TypeHelper::numericOrNull($row['avg_golden_result'] ?? null),
            maxGoldenResult: TypeHelper::numericOrNull($row['max_golden_result'] ?? null),
            totalGolden: TypeHelper::intOrNull($row['total_golden'] ?? null),
            avgGolden: TypeHelper::numericOrNull($row['avg_golden'] ?? null),
            maxGolden: TypeHelper::intOrNull($row['max_golden'] ?? null),
            totalRescue: TypeHelper::intOrNull($row['total_rescue'] ?? null),
            avgRescue: TypeHelper::numericOrNull($row['avg_rescue'] ?? null),
            totalRescued: TypeHelper::intOrNull($row['total_rescued'] ?? null),
            avgRescued: TypeHelper::numericOrNull($row['avg_rescued'] ?? null),
            totalBoss: TypeHelper::intOrNull($row['total_boss'] ?? null),
            avgBoss: TypeHelper::numericOrNull($row['avg_boss'] ?? null),
        );
    }

    /**
     * Returns the cleared jobs per job
     */
    public function clearRate(): float
    {
        return $this->jobs > 0 ? $this->cleared / $this->jobs : 0.0;
    }

    /**
     * Returns the waves played per job
     */
    public function wavesPerJob(): float
    {
        return $this->jobs > 0 ? $this->waves / $this->jobs : 0.0;
    }
}
