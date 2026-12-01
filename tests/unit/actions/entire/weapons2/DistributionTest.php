<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\entire\weapons2;

use Codeception\Test\Unit;
use app\actions\entire\weapons2\Distribution;

use function sqrt;

final class DistributionTest extends Unit
{
    public function testStats(): void
    {
        // 0 kills in 2 battles, 1 kill in 1 battle, 4 kills in 1 battle
        $dist = new Distribution([
            ['times' => 0, 'battles' => 2],
            ['times' => 1, 'battles' => 1],
            ['times' => 4, 'battles' => 1],
        ]);

        $this->assertSame(4, $dist->battles());
        $this->assertSame(5, $dist->total());
        $this->assertSame(1.25, $dist->average());
        $this->assertEqualsWithDelta(sqrt((2 * 1.25 ** 2 + 0.25 ** 2 + 2.75 ** 2) / 4), $dist->stddev(), 1e-9);
        $this->assertSame(0, $dist->min());
        $this->assertSame(4, $dist->max());
    }

    public function testAverageIsIntWhenDivisible(): void
    {
        // The view formats an int average as an integer
        $dist = new Distribution([
            ['times' => 1, 'battles' => 1],
            ['times' => 3, 'battles' => 1],
        ]);

        $this->assertSame(2, $dist->average());
    }

    public function testQuantile(): void
    {
        // Sorted: 0, 0, 1, 4
        $dist = new Distribution([
            ['times' => 0, 'battles' => 2],
            ['times' => 1, 'battles' => 1],
            ['times' => 4, 'battles' => 1],
        ]);

        $this->assertSame(0, $dist->quantile(1));
        $this->assertSame(0, $dist->quantile(2));
        $this->assertSame(1, $dist->quantile(3));
        $this->assertSame(4, $dist->quantile(4));
        $this->assertNull($dist->quantile(5));
        $this->assertNull($dist->quantile(0));
    }

    public function testWithoutBattles(): void
    {
        $dist = new Distribution([]);

        $this->assertSame(0, $dist->battles());
        $this->assertNull($dist->average());
        $this->assertNull($dist->stddev());
        $this->assertNull($dist->min());
        $this->assertNull($dist->max());
    }
}
