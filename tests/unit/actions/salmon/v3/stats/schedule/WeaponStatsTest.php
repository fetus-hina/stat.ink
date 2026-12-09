<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\salmon\v3\stats\schedule;

use Codeception\Test\Unit;
use TypeError;
use app\actions\salmon\v3\stats\schedule\WeaponStats;

final class WeaponStatsTest extends Unit
{
    public function testFromRowReadsDatabaseValues(): void
    {
        $this->assertEquals(
            new WeaponStats(5, 12, 9, 3, 1),
            WeaponStats::fromRow([
                'weapon_id' => '5',
                'normal_waves' => '12',
                'normal_cleared' => '9',
                'xtra_waves' => '3',
                'xtra_cleared' => '1',
            ]),
        );
    }

    public function testFromRowRejectsMissingWaves(): void
    {
        $this->expectException(TypeError::class);
        WeaponStats::fromRow(['weapon_id' => '5']);
    }

    public function testTotalsAndRates(): void
    {
        $stats = new WeaponStats(5, 12, 9, 4, 1);

        $this->assertSame(16, $stats->totalWaves());
        $this->assertSame(0.75, $stats->normalClearRate());
        $this->assertSame(0.25, $stats->xtraClearRate());
    }

    public function testRatesWithoutWaves(): void
    {
        $stats = new WeaponStats(5, 0, 0, 0, 0);

        $this->assertSame(0, $stats->totalWaves());
        $this->assertNull($stats->normalClearRate());
        $this->assertNull($stats->xtraClearRate());
    }
}
