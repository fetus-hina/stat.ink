<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats\dailyReport;

use TypeError;
use app\components\helpers\KillRatio;
use app\components\helpers\TypeHelper;
use app\components\helpers\WinRate;

/**
 * The battles, wins and statistics of a group of battles: a day, or a lobby, rule, stage and weapon of a day
 */
final readonly class Summary
{
    /**
     * @param int $killsForRatio The kills of the battles that have both kills and deaths
     * @param int $deathsForRatio The deaths of the battles that have both kills and deaths
     * @param array<string, ColumnStats> $stats `[column => statistics]`
     */
    public function __construct(
        public int $battles,
        public int $wins,
        public int $killsForRatio,
        public int $deathsForRatio,
        public array $stats,
    ) {
    }

    /**
     * @param array<mixed> $row A row of the query
     * @param list<string> $columns The columns of battle3 summarized in the row
     * @throws TypeError
     */
    public static function fromRow(array $row, array $columns): self
    {
        $stats = [];
        foreach ($columns as $column) {
            $stats[$column] = ColumnStats::fromRow($row, $column);
        }

        return new self(
            battles: TypeHelper::int($row['battles'] ?? null),
            wins: TypeHelper::int($row['wins'] ?? null),
            killsForRatio: TypeHelper::int($row['kills_for_ratio'] ?? null),
            deathsForRatio: TypeHelper::int($row['deaths_for_ratio'] ?? null),
            stats: $stats,
        );
    }

    /**
     * @see WinRate::fromCounts()
     */
    public function winRate(): ?float
    {
        return WinRate::fromCounts($this->wins, $this->battles);
    }

    /**
     * Returns the kills per death: KillRatio::INFINITY for kills without deaths, null without kills and deaths
     */
    public function killRatio(): ?float
    {
        return KillRatio::fromCounts($this->killsForRatio, $this->deathsForRatio);
    }
}
