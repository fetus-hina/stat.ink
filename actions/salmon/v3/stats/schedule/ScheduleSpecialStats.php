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
 * The jobs of a user in a schedule with a special weapon
 *
 * The averages keep the representation of the database (a numeric string), so that the formatter shows them as they are.
 */
final readonly class ScheduleSpecialStats
{
    /**
     * @param int $count The jobs
     * @param int $cleared The cleared jobs
     * @param int|float|numeric-string|null $avgWaves
     * @param int|float|numeric-string|null $avgGolden
     * @param int|float|numeric-string|null $avgPower
     * @param int|float|numeric-string|null $avgRescues
     * @param int|float|numeric-string|null $avgRescued
     * @param int|float|numeric-string|null $avgDefeatBoss
     */
    public function __construct(
        public int $specialId,
        public int $count,
        public int $cleared,
        public int|float|string|null $avgWaves,
        public ?int $maxGolden,
        public ?int $totalGolden,
        public int|float|string|null $avgGolden,
        public ?int $maxPower,
        public ?int $totalPower,
        public int|float|string|null $avgPower,
        public ?int $totalRescues,
        public int|float|string|null $avgRescues,
        public ?int $totalRescued,
        public int|float|string|null $avgRescued,
        public ?int $totalDefeatBoss,
        public int|float|string|null $avgDefeatBoss,
    ) {
    }

    /**
     * @param array<mixed> $row A row of the query
     * @throws TypeError
     */
    public static function fromRow(array $row): self
    {
        return new self(
            specialId: TypeHelper::int($row['special_id'] ?? null),
            count: TypeHelper::int($row['count'] ?? null),
            cleared: TypeHelper::int($row['cleared'] ?? null),
            avgWaves: TypeHelper::numericOrNull($row['avg_waves'] ?? null),
            maxGolden: TypeHelper::intOrNull($row['max_golden'] ?? null),
            totalGolden: TypeHelper::intOrNull($row['total_golden'] ?? null),
            avgGolden: TypeHelper::numericOrNull($row['avg_golden'] ?? null),
            maxPower: TypeHelper::intOrNull($row['max_power'] ?? null),
            totalPower: TypeHelper::intOrNull($row['total_power'] ?? null),
            avgPower: TypeHelper::numericOrNull($row['avg_power'] ?? null),
            totalRescues: TypeHelper::intOrNull($row['total_rescues'] ?? null),
            avgRescues: TypeHelper::numericOrNull($row['avg_rescues'] ?? null),
            totalRescued: TypeHelper::intOrNull($row['total_rescued'] ?? null),
            avgRescued: TypeHelper::numericOrNull($row['avg_rescued'] ?? null),
            totalDefeatBoss: TypeHelper::intOrNull($row['total_defeat_boss'] ?? null),
            avgDefeatBoss: TypeHelper::numericOrNull($row['avg_defeat_boss'] ?? null),
        );
    }

    /**
     * Returns the cleared jobs per job, or null without jobs
     */
    public function clearRate(): ?float
    {
        return $this->count > 0 ? $this->cleared / $this->count : null;
    }
}
