<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\entire\knockout;

use Codeception\Test\Unit;
use app\actions\entire\knockout\KnockoutCount;

final class KnockoutCountTest extends Unit
{
    public function testSumAddsTheBattlesAndTheKnockouts(): void
    {
        $sum = KnockoutCount::sum([
            new KnockoutCount(10, 3),
            new KnockoutCount(5, 0),
            new KnockoutCount(1, 1),
        ]);

        $this->assertSame(16, $sum->battles);
        $this->assertSame(4, $sum->knockouts);
    }

    public function testSumOfNothingIsZero(): void
    {
        $sum = KnockoutCount::sum([]);

        $this->assertSame(0, $sum->battles);
        $this->assertSame(0, $sum->knockouts);
    }

    public function testPieDataIsWhatThePieChartReads(): void
    {
        $this->assertSame(['battle' => 10, 'ko' => 3], new KnockoutCount(10, 3)->pieData());
    }
}
