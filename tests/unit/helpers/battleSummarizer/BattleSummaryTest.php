<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers\battleSummarizer;

use Codeception\Test\Unit;
use TypeError;
use app\components\helpers\battleSummarizer\BattleSummary;

final class BattleSummaryTest extends Unit
{
    public function testFromRow(): void
    {
        $summary = BattleSummary::fromRow([
            'battle_count' => 10,
            'wp' => '60.0000000000000000',
            'battle_count_short' => '4',
            'kd_present' => 9,
            'total_kill' => 45,
            'total_death' => 30,
            'median_kill' => 4.5,
            'stddev_inked' => '123.45',
        ]);

        $this->assertSame(10, $summary->battle_count);
        $this->assertSame(4, $summary->battle_count_short);
        $this->assertSame(9, $summary->kd_present);
        $this->assertSame(45, $summary->total_kill);
        $this->assertSame(30, $summary->total_death);

        // Rates and distributions keep the representation of the database
        $this->assertSame('60.0000000000000000', $summary->wp);
        $this->assertSame(4.5, $summary->median_kill);
        $this->assertSame('123.45', $summary->stddev_inked);
    }

    public function testMissingColumnsAreNull(): void
    {
        // Splatoon 1 has only a few columns, and SUM() of no battles is NULL
        $summary = BattleSummary::fromRow([
            'battle_count' => 0,
            'wp' => null,
            'wp_short' => null,
            'total_kill' => null,
            'total_death' => null,
            'kd_present' => null,
        ]);

        $this->assertSame(0, $summary->battle_count);
        $this->assertNull($summary->wp);
        $this->assertNull($summary->kd_present);
        $this->assertNull($summary->win_short);
        $this->assertNull($summary->battle_count_short);
        $this->assertNull($summary->max_inked);
    }

    public function testInvalidValue(): void
    {
        $this->expectException(TypeError::class);
        BattleSummary::fromRow(['battle_count' => 1, 'wp' => 'abc']);
    }
}
