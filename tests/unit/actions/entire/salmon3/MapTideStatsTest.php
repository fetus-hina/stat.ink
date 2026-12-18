<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\entire\salmon3;

use Codeception\Test\Unit;
use app\actions\entire\salmon3\MapTideStats;

final class MapTideStatsTest extends Unit
{
    public function testListFromRowsGroupsByStage(): void
    {
        $list = MapTideStats::listFromRows([
            self::row(stageId: '1', bigStageId: null, tideId: '1', jobs: '10', cleared: '6'),
            self::row(stageId: '1', bigStageId: null, tideId: '2', jobs: '20', cleared: '15'),
            self::row(stageId: null, bigStageId: '7', tideId: '1', jobs: '5', cleared: '1'),
        ]);

        $this->assertEquals(
            [
                new MapTideStats(1, null, 30, 21, [1 => 10, 2 => 20], [1 => 6, 2 => 15]),
                new MapTideStats(null, 7, 5, 1, [1 => 5], [1 => 1]),
            ],
            $list,
        );
    }

    public function testListFromRowsWithoutRows(): void
    {
        $this->assertSame([], MapTideStats::listFromRows([]));
    }

    public function testClearRates(): void
    {
        $stats = new MapTideStats(1, null, 30, 21, [1 => 10, 2 => 0], [1 => 6, 2 => 0]);

        $this->assertSame(0.7, $stats->clearRate());
        $this->assertSame(0.6, $stats->tideClearRate(1));
        $this->assertNull($stats->tideClearRate(2));
        $this->assertNull($stats->tideClearRate(3));
        $this->assertNull(new MapTideStats(1, null, 0, 0, [], [])->clearRate());
    }

    /**
     * @return array<string, string|null>
     */
    private static function row(?string $stageId, ?string $bigStageId, string $tideId, string $jobs, string $cleared): array
    {
        return [
            'stage_id' => $stageId,
            'big_stage_id' => $bigStageId,
            'tide_id' => $tideId,
            'jobs' => $jobs,
            'cleared' => $cleared,
        ];
    }
}
