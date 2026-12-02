<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\stage\map;

use Codeception\Test\Unit;
use app\actions\stage\map\History;
use app\components\helpers\Battle as BattleHelper;

final class HistoryTest extends Unit
{
    public function testLatest(): void
    {
        // Period 7 only gives the interval before period 8
        $list = History::latest([10, 8, 7], 2);

        [$start10, $end10] = BattleHelper::periodToRange(10);
        [$start8, $end8] = BattleHelper::periodToRange(8);
        $this->assertEquals(
            [
                new History($start10, $end10, 4 * 3600),
                new History($start8, $end8, 0),
            ],
            $list,
        );
    }

    public function testLatestWithFewPeriods(): void
    {
        // The oldest period has no interval
        [$start5, $end5] = BattleHelper::periodToRange(5);
        $this->assertEquals([new History($start5, $end5, null)], History::latest([5], 2));
        $this->assertSame([], History::latest([], 2));
    }

    public function testLatestWithoutCount(): void
    {
        // Every period without a count
        [$start10] = BattleHelper::periodToRange(10);
        [$start8, $end8] = BattleHelper::periodToRange(8);
        [$start7, $end7] = BattleHelper::periodToRange(7);
        $this->assertEquals(
            [
                new History($start10, $start10 + 4 * 3600, $start10 - $end8),
                new History($start8, $end8, 0),
                new History($start7, $end7, null),
            ],
            History::latest([10, 8, 7]),
        );
    }

    public function testLatestSortsPeriods(): void
    {
        $this->assertEquals(History::latest([10, 8, 7], 2), History::latest([7, 10, 8], 2));
    }
}
