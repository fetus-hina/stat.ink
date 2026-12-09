<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\salmon\v3\stats\schedule;

use Codeception\Test\Unit;
use TypeError;
use app\actions\salmon\v3\stats\schedule\ScheduleSpecialStats;

final class ScheduleSpecialStatsTest extends Unit
{
    public function testFromRowReadsDatabaseValues(): void
    {
        $stats = ScheduleSpecialStats::fromRow([
            'special_id' => '3',
            'count' => '8',
            'cleared' => '6',
            'avg_waves' => '2.7500000000000000',
            'max_golden' => '40',
            'total_golden' => '200',
            'avg_golden' => '25.0000000000000000',
            'max_power' => '2000',
            'total_power' => '12000',
            'avg_power' => '1500.0000000000000000',
            'total_rescues' => '10',
            'avg_rescues' => '1.2500000000000000',
            'total_rescued' => '8',
            'avg_rescued' => '1.0000000000000000',
            'total_defeat_boss' => '80',
            'avg_defeat_boss' => '10.0000000000000000',
        ]);

        $this->assertSame(3, $stats->specialId);
        $this->assertSame(8, $stats->count);
        $this->assertSame(6, $stats->cleared);
        // Averages keep the representation of the database for the formatter
        $this->assertSame('2.7500000000000000', $stats->avgWaves);
        $this->assertSame(40, $stats->maxGolden);
        $this->assertSame(200, $stats->totalGolden);
        $this->assertSame('25.0000000000000000', $stats->avgGolden);
        $this->assertSame(12000, $stats->totalPower);
        $this->assertSame('1.2500000000000000', $stats->avgRescues);
        $this->assertSame('1.0000000000000000', $stats->avgRescued);
        $this->assertSame('10.0000000000000000', $stats->avgDefeatBoss);
    }

    public function testFromRowKeepsMissingValuesAsNull(): void
    {
        $stats = ScheduleSpecialStats::fromRow([
            'special_id' => 3,
            'count' => 1,
            'cleared' => 0,
            'avg_waves' => null,
            'max_golden' => null,
            'total_golden' => null,
            'avg_golden' => null,
            'max_power' => null,
            'total_power' => null,
            'avg_power' => null,
            'total_rescues' => null,
            'avg_rescues' => null,
            'total_rescued' => null,
            'avg_rescued' => null,
            'total_defeat_boss' => null,
            'avg_defeat_boss' => null,
        ]);

        $this->assertNull($stats->avgWaves);
        $this->assertNull($stats->maxGolden);
        $this->assertNull($stats->avgDefeatBoss);
    }

    public function testFromRowRejectsMissingCount(): void
    {
        $this->expectException(TypeError::class);
        ScheduleSpecialStats::fromRow(['special_id' => 3]);
    }

    public function testClearRate(): void
    {
        $this->assertSame(0.75, self::stats(count: 8, cleared: 6)->clearRate());
        $this->assertNull(self::stats(count: 0, cleared: 0)->clearRate());
    }

    private static function stats(int $count, int $cleared): ScheduleSpecialStats
    {
        return new ScheduleSpecialStats(
            specialId: 1,
            count: $count,
            cleared: $cleared,
            avgWaves: null,
            maxGolden: null,
            totalGolden: null,
            avgGolden: null,
            maxPower: null,
            totalPower: null,
            avgPower: null,
            totalRescues: null,
            avgRescues: null,
            totalRescued: null,
            avgRescued: null,
            totalDefeatBoss: null,
            avgDefeatBoss: null,
        );
    }
}
