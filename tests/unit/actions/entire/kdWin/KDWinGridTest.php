<?php

declare(strict_types=1);

namespace tests\actions\entire\kdWin;

use Codeception\Test\Unit;
use app\actions\entire\kdWin\KDWinGrid;

use function array_fill;

final class KDWinGridTest extends Unit
{
    public function testEmptyGrid(): void
    {
        $grid = KDWinGrid::build([], 2);

        $empty = ['battle' => 0, 'win' => 0];
        $this->assertSame(array_fill(0, 3, array_fill(0, 3, $empty)), $grid);
    }

    public function testSumsRowsOfSameCell(): void
    {
        $grid = KDWinGrid::build(
            [
                ['kill' => 1, 'death' => 2, 'battle' => 10, 'win' => 4],
                ['kill' => 1, 'death' => 2, 'battle' => 5, 'win' => 1],
                ['kill' => 0, 'death' => 0, 'battle' => 3, 'win' => 3],
            ],
            2,
        );

        $this->assertSame(['battle' => 15, 'win' => 5], $grid[1][2]);
        $this->assertSame(['battle' => 3, 'win' => 3], $grid[0][0]);
        $this->assertSame(['battle' => 0, 'win' => 0], $grid[2][1]);
    }

    public function testPutsOverLimitIntoLastCell(): void
    {
        $grid = KDWinGrid::build(
            [
                ['kill' => 2, 'death' => 5, 'battle' => 1, 'win' => 1],
                ['kill' => 9, 'death' => 2, 'battle' => 2, 'win' => 0],
                ['kill' => 3, 'death' => 3, 'battle' => 4, 'win' => 2],
            ],
            2,
        );

        $this->assertSame(['battle' => 7, 'win' => 3], $grid[2][2]);
    }
}
