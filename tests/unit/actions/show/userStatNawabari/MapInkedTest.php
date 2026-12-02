<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\show\userStatNawabari;

use Codeception\Test\Unit;
use app\actions\show\userStatNawabari\MapInked;

final class MapInkedTest extends Unit
{
    public function testChartPointsAreOldestFirstWithTheLatestAtZero(): void
    {
        // newest first
        $map = self::map([300, 200, 100]);

        $this->assertSame([[-2, 100], [-1, 200], [0, 300]], $map->chartPoints());
    }

    public function testChartPointsWithoutBattles(): void
    {
        $this->assertSame([], self::map([])->chartPoints());
    }

    /**
     * @param list<int> $inked
     */
    private static function map(array $inked): MapInked
    {
        return new MapInked(
            key: 'arowana',
            name: 'Arowana Mall',
            area: 2000,
            inked: $inked,
            stats: [],
            avgInked: null,
        );
    }
}
