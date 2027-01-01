<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\salmon2Query;

use ValueError;
use app\components\helpers\TypeHelper;

use function sprintf;

/**
 * The summary of a user's Salmon Run jobs of Splatoon 2, as Salmon2Query::summary() aggregates them
 *
 * The counts are 0 when there is no job.
 */
final readonly class Salmon2Summary
{
    /**
     * @param int $hasResult The number of the jobs that have the number of the cleared waves
     * @param int|float|numeric-string|null $avgWaves
     */
    public function __construct(
        public int $count,
        public int $hasResult,
        public int $w3Cleared,
        public int $w2Cleared,
        public int $w1Cleared,
        public int|float|string|null $avgWaves,
        public Salmon2SummaryStats $golden,
        public Salmon2SummaryStats $power,
        public Salmon2SummaryStats $rescue,
        public Salmon2SummaryStats $death,
    ) {
    }

    /**
     * @param array<mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            count: TypeHelper::intOrNull($row['count'] ?? null) ?? 0,
            hasResult: TypeHelper::intOrNull($row['has_result'] ?? null) ?? 0,
            w3Cleared: TypeHelper::intOrNull($row['w3_cleared'] ?? null) ?? 0,
            w2Cleared: TypeHelper::intOrNull($row['w2_cleared'] ?? null) ?? 0,
            w1Cleared: TypeHelper::intOrNull($row['w1_cleared'] ?? null) ?? 0,
            avgWaves: TypeHelper::numericOrNull($row['avg_waves'] ?? null),
            golden: Salmon2SummaryStats::fromRow($row, 'golden'),
            power: Salmon2SummaryStats::fromRow($row, 'power'),
            rescue: Salmon2SummaryStats::fromRow($row, 'rescue'),
            death: Salmon2SummaryStats::fromRow($row, 'death'),
        );
    }

    /**
     * Returns the share of the jobs that cleared $waves waves or more in the jobs that have the result,
     * or null when no job has the result
     *
     * @throws ValueError when $waves is not 1, 2 or 3
     */
    public function clearRate(int $waves): ?float
    {
        $cleared = match ($waves) {
            1 => $this->w1Cleared,
            2 => $this->w2Cleared,
            3 => $this->w3Cleared,
            default => throw new ValueError(sprintf('The waves must be 1, 2 or 3, %d given', $waves)),
        };

        return $this->hasResult > 0 ? $cleared / $this->hasResult : null;
    }
}
