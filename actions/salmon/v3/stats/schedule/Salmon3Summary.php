<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\salmon\v3\stats\schedule;

use app\components\helpers\TypeHelper;

/**
 * The summary of a user's Salmon Run jobs of Splatoon 3, in a schedule or in all schedules
 *
 * The counts are 0 when there is no job. "golden" and "power" are the team totals, "...Individual" the user's.
 */
final readonly class Salmon3Summary
{
    public function __construct(
        public int $count,
        public int $cleared,
        public ?float $avgWaves,
        public ?float $maxDangerRate,
        public int $kingAppears,
        public int $kingDefeated,
        public int $totalGoldScale,
        public int $totalSilverScale,
        public int $totalBronzeScale,
        public Salmon3SummaryStats $golden,
        public Salmon3SummaryStats $goldenIndividual,
        public Salmon3SummaryStats $power,
        public Salmon3SummaryStats $powerIndividual,
        public Salmon3SummaryStats $rescues,
        public Salmon3SummaryStats $rescued,
        public Salmon3SummaryStats $defeatBoss,
    ) {
    }

    /**
     * @param array<mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $count = static fn (string $key): int => TypeHelper::intOrNull($row[$key] ?? null) ?? 0;

        return new self(
            count: $count('count'),
            cleared: $count('cleared'),
            avgWaves: TypeHelper::floatOrNull($row['avg_waves'] ?? null),
            maxDangerRate: TypeHelper::floatOrNull($row['max_danger_rate'] ?? null),
            kingAppears: $count('king_appears'),
            kingDefeated: $count('king_defeated'),
            totalGoldScale: $count('total_gold_scale'),
            totalSilverScale: $count('total_silver_scale'),
            totalBronzeScale: $count('total_bronze_scale'),
            golden: Salmon3SummaryStats::fromRow($row, 'golden'),
            goldenIndividual: Salmon3SummaryStats::fromRow($row, 'golden_individual'),
            power: Salmon3SummaryStats::fromRow($row, 'power'),
            powerIndividual: Salmon3SummaryStats::fromRow($row, 'power_individual'),
            rescues: Salmon3SummaryStats::fromRow($row, 'rescues'),
            rescued: Salmon3SummaryStats::fromRow($row, 'rescued'),
            defeatBoss: Salmon3SummaryStats::fromRow($row, 'defeat_boss'),
        );
    }

    /**
     * Returns the share of the cleared jobs, or null when there is no job
     */
    public function clearRate(): ?float
    {
        return $this->count > 0 ? $this->cleared / $this->count : null;
    }

    /**
     * Returns the share of the defeated King Salmonids in the cleared jobs that they appeared in,
     * or null when none appeared
     */
    public function kingDefeatRate(): ?float
    {
        return $this->kingAppears > 0 ? $this->kingDefeated / $this->kingAppears : null;
    }
}
