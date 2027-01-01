<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\salmon3;

use TypeError;
use app\components\helpers\TypeHelper;

use function array_sum;
use function sprintf;

/**
 * The jobs of all users on a stage (or a Big Run stage), by water level
 */
final readonly class MapTideStats
{
    /**
     * @param int|null $stageId The stage, null for a Big Run stage
     * @param int|null $bigStageId The Big Run stage, null for a normal stage
     * @param int $total The jobs
     * @param int $clear The cleared jobs
     * @param array<int, int> $tides `[tideId => jobs]`
     * @param array<int, int> $clears `[tideId => cleared jobs]`
     */
    public function __construct(
        public ?int $stageId,
        public ?int $bigStageId,
        public int $total,
        public int $clear,
        public array $tides,
        public array $clears,
    ) {
    }

    /**
     * Builds the stats by stage from the rows of the query by stage and water level
     *
     * @param array<array<mixed>> $rows
     * @return list<self> In the order of the first row of each stage
     * @throws TypeError
     */
    public static function listFromRows(array $rows): array
    {
        /** @var array<string, array{stageId: int|null, bigStageId: int|null, tides: array<int, int>, clears: array<int, int>}> $groups */
        $groups = [];
        foreach ($rows as $row) {
            $stageId = TypeHelper::intOrNull($row['stage_id'] ?? null);
            $bigStageId = TypeHelper::intOrNull($row['big_stage_id'] ?? null);
            $tideId = TypeHelper::int($row['tide_id'] ?? null);
            $key = sprintf('%d-%d', $stageId ?? 0, $bigStageId ?? 0);
            $groups[$key] ??= ['stageId' => $stageId, 'bigStageId' => $bigStageId, 'tides' => [], 'clears' => []];
            $groups[$key]['tides'][$tideId] = TypeHelper::int($row['jobs'] ?? null);
            $groups[$key]['clears'][$tideId] = TypeHelper::int($row['cleared'] ?? null);
        }

        $ret = [];
        foreach ($groups as $group) {
            $ret[] = new self(
                stageId: $group['stageId'],
                bigStageId: $group['bigStageId'],
                total: array_sum($group['tides']),
                clear: array_sum($group['clears']),
                tides: $group['tides'],
                clears: $group['clears'],
            );
        }

        return $ret;
    }

    /**
     * Returns the cleared jobs per job, or null without jobs
     */
    public function clearRate(): ?float
    {
        return $this->total > 0 ? $this->clear / $this->total : null;
    }

    /**
     * Returns the cleared jobs per job at a water level, or null without jobs at it
     */
    public function tideClearRate(int $tideId): ?float
    {
        $jobs = $this->tides[$tideId] ?? 0;
        $cleared = $this->clears[$tideId] ?? null;

        return $jobs > 0 && $cleared !== null ? $cleared / $jobs : null;
    }
}
