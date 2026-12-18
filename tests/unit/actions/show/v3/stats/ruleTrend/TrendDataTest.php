<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\show\v3\stats\ruleTrend;

use Codeception\Test\Unit;
use app\actions\show\v3\stats\ruleTrend\TrendData;

use function array_fill;
use function count;

final class TrendDataTest extends Unit
{
    public function testFromRowsWithoutBattles(): void
    {
        $data = TrendData::fromRows([], 10, 5);

        $this->assertSame(0, $data->battles);
        $this->assertFalse($data->thinned);
        $this->assertSame([], $data->all['battle']);
        $this->assertNull($data->recent);
    }

    public function testFromRowsMakesTheSeriesOfEveryBattle(): void
    {
        $data = TrendData::fromRows(
            [
                self::row(isWin: true, kill: 4, death: 2),
                self::row(isWin: false, kill: null, death: 3),
                self::row(isWin: true, kill: 2, death: 2),
            ],
            10,
            5,
        );

        $this->assertSame(3, $data->battles);
        $this->assertFalse($data->thinned);
        $this->assertSame([1, 2, 3], $data->all['battle']);
        $this->assertEqualsWithDelta([100.0, 50.0, 2 / 3 * 100], $data->all['winRate'], 1e-9);
        // Kills and deaths count only when both are known
        $this->assertEqualsWithDelta([4.0, 4.0, 3.0], $data->all['avgKill'], 1e-9);
        $this->assertEqualsWithDelta([2.0, 2.0, 2.0], $data->all['avgDeath'], 1e-9);
        $this->assertNull($data->recent);
    }

    public function testFromRowsThinsOutTheChartOfAllBattles(): void
    {
        $data = TrendData::fromRows(array_fill(0, 30, self::row()), 10, 50);

        $this->assertSame(30, $data->battles);
        $this->assertTrue($data->thinned);
        $this->assertLessThanOrEqual(10, count($data->all['battle']));
        $this->assertSame(30, $data->all['battle'][count($data->all['battle']) - 1]);
    }

    public function testFromRowsMakesTheChartOfRecentBattles(): void
    {
        $rows = [
            ...array_fill(0, 4, self::row(isWin: false)),
            ...array_fill(0, 2, self::row(isWin: true)),
        ];
        $data = TrendData::fromRows($rows, 10, 2);

        $this->assertNotNull($data->recent);
        $this->assertSame([5, 6], $data->recent['battle']);
        // The cumulative values start over within the recent battles
        $this->assertEqualsWithDelta([100.0, 100.0], $data->recent['winRate'], 1e-9);
    }

    /**
     * @return array{
     *   is_win: bool,
     *   kill: int|null,
     *   death: int|null,
     *   special: int|null,
     *   inked: int|null,
     *   rank: int|null,
     *   x_power: float|null
     * }
     */
    private static function row(bool $isWin = true, ?int $kill = 1, ?int $death = 1): array
    {
        return [
            'is_win' => $isWin,
            'kill' => $kill,
            'death' => $death,
            'special' => 1,
            'inked' => 100,
            'rank' => null,
            'x_power' => null,
        ];
    }
}
