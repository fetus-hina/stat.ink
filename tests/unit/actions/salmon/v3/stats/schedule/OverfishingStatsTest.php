<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\salmon\v3\stats\schedule;

use Codeception\Test\Unit;
use app\actions\salmon\v3\stats\schedule\OverfishingStats;
use app\actions\salmon\v3\stats\schedule\OverfishingTotal;
use app\actions\salmon\v3\stats\schedule\OverfishingWave;

final class OverfishingStatsTest extends Unit
{
    public function testTotalFromRow(): void
    {
        $this->assertEquals(
            new OverfishingTotal(120, 150, 180, null),
            OverfishingTotal::fromRow([
                'total_3_night' => '120',
                'total_2_night' => '150',
                'total_1_night' => '180',
                'total_0_night' => null,
            ]),
        );
    }

    public function testWaveFromRow(): void
    {
        $this->assertEquals(
            new OverfishingWave(-1, 2, 45),
            OverfishingWave::fromRow(['event_id' => '-1', 'tide_id' => '2', 'golden_eggs' => '45']),
        );
    }

    public function testWavesOfEvent(): void
    {
        $day1 = new OverfishingWave(-1, 1, 30);
        $day2 = new OverfishingWave(-1, 2, 40);
        $rush = new OverfishingWave(3, 2, 90);
        $stats = new OverfishingStats(new OverfishingTotal(null, null, null, null), [$day1, $rush, $day2]);

        $this->assertSame([$day1, $day2], $stats->wavesOfEvent(null));
        $this->assertSame([$rush], $stats->wavesOfEvent(3));
        $this->assertSame([], $stats->wavesOfEvent(4));
    }
}
