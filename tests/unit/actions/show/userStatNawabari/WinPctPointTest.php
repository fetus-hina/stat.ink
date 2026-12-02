<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\show\userStatNawabari;

use Codeception\Test\Unit;
use app\actions\show\userStatNawabari\WinPctPoint;

use function array_fill;
use function array_map;
use function json_encode;

final class WinPctPointTest extends Unit
{
    public function testSeriesIsOldestFirst(): void
    {
        // newest first: lose, win, win
        $series = WinPctPoint::series([false, true, true], 'nawabari');

        $this->assertSame([-2, -1, 0], array_map(static fn (WinPctPoint $p): int => $p->index, $series));
        $this->assertSame([true, true, false], array_map(static fn (WinPctPoint $p): bool => $p->is_win, $series));
        $this->assertSame('nawabari', $series[0]->rule);
    }

    public function testTotalWinPct(): void
    {
        $series = WinPctPoint::series([false, true, true], 'nawabari');

        $this->assertSame(100, $series[0]->totalWP);
        $this->assertSame(100, $series[1]->totalWP);
        $this->assertEqualsWithDelta(200 / 3, $series[2]->totalWP, 1e-9);
    }

    public function testMovingWinPctNeedsEnoughBattles(): void
    {
        $series = WinPctPoint::series(array_fill(0, 20, true), 'nawabari');

        $this->assertNull($series[18]->movingWP);
        $this->assertSame(100.0, $series[19]->movingWP);
        $this->assertNull($series[19]->movingWP50);
    }

    public function testMovingWinPctUsesTheLatestBattles(): void
    {
        // newest first: 10 wins, then 40 losses (the oldest)
        $series = WinPctPoint::series([...array_fill(0, 10, true), ...array_fill(0, 40, false)], 'nawabari');

        $last = $series[49];
        $this->assertSame(50.0, $last->movingWP);
        $this->assertSame(20.0, $last->movingWP50);
        $this->assertSame(20, $last->totalWP);
    }

    public function testEmpty(): void
    {
        $this->assertSame([], WinPctPoint::series([], 'nawabari'));
    }

    public function testJsonKeepsTheKeysForTheScript(): void
    {
        $this->assertSame(
            '[{"index":0,"is_win":true,"rule":"nawabari","totalWP":100,"movingWP":null,"movingWP50":null}]',
            json_encode(WinPctPoint::series([true], 'nawabari')),
        );
    }
}
