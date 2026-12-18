<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\show\v3\stats;

use Codeception\Test\Unit;
use TypeError;
use app\actions\show\v3\stats\WinKdStats;

final class WinKdStatsTest extends Unit
{
    public function testFromRowReadsDatabaseValues(): void
    {
        $stats = WinKdStats::fromRow([
            'battles' => '12',
            'wins' => '7',
            'kills' => '5.25',
            'kill_stddev' => '1.5',
            'deaths' => '3.0',
            'death_stddev' => '0',
        ]);

        $this->assertSame(12, $stats->battles);
        $this->assertSame(7, $stats->wins);
        $this->assertSame(5.25, $stats->kills);
        $this->assertSame(1.5, $stats->killStddev);
        $this->assertSame(3.0, $stats->deaths);
        $this->assertSame(0.0, $stats->deathStddev);
    }

    public function testFromRowKeepsMissingKillsAndDeathsAsNull(): void
    {
        $stats = WinKdStats::fromRow([
            'battles' => 3,
            'wins' => 0,
            'kills' => null,
            'kill_stddev' => null,
            'deaths' => null,
            'death_stddev' => null,
        ]);

        $this->assertSame(3, $stats->battles);
        $this->assertSame(0, $stats->wins);
        $this->assertNull($stats->kills);
        $this->assertNull($stats->killStddev);
        $this->assertNull($stats->deaths);
        $this->assertNull($stats->deathStddev);
    }

    public function testFromRowRejectsMissingBattles(): void
    {
        $this->expectException(TypeError::class);
        WinKdStats::fromRow(['wins' => 1]);
    }
}
