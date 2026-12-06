<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\salmon\v3\stats\bosses;

use Codeception\Test\Unit;
use TypeError;
use app\actions\salmon\v3\stats\bosses\BossStats;

final class BossStatsTest extends Unit
{
    public function testFromRow(): void
    {
        $stats = BossStats::fromRow([
            'boss_key' => 'bakudan',
            'appearances' => 10,
            'defeated' => '8',
            'defeated_by_me' => 2,
        ]);

        $this->assertSame('bakudan', $stats->boss_key);
        $this->assertSame(10, $stats->appearances);
        $this->assertSame(8, $stats->defeated);
        $this->assertSame(2, $stats->defeated_by_me);
    }

    public function testFromRowRejectsAMissingCount(): void
    {
        $this->expectException(TypeError::class);

        BossStats::fromRow([
            'boss_key' => 'bakudan',
            'appearances' => null,
            'defeated' => 0,
            'defeated_by_me' => 0,
        ]);
    }

    public function testRates(): void
    {
        $stats = new BossStats('bakudan', 10, 8, 2);

        $this->assertEqualsWithDelta(0.8, $stats->defeatRate(), 1e-9);
        $this->assertEqualsWithDelta(0.2, $stats->myDefeatRate(), 1e-9);
        $this->assertEqualsWithDelta(0.25, $stats->contribution(), 1e-9);
    }

    public function testRatesWithoutAppearancesOrDefeats(): void
    {
        $stats = new BossStats('bakudan', 0, 0, 0);

        $this->assertNull($stats->defeatRate());
        $this->assertNull($stats->myDefeatRate());
        $this->assertNull($stats->contribution());
    }
}
