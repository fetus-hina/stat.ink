<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\salmon\v3\stats\schedule;

use Codeception\Test\Unit;
use TypeError;
use app\actions\salmon\v3\stats\schedule\PlayerStats;

final class PlayerStatsTest extends Unit
{
    public function testFromRowReadsDatabaseValues(): void
    {
        $stats = PlayerStats::fromRow([
            ...self::row(),
            'name' => 'Player',
            'number' => '1234',
            'jobs' => '4',
            'cleared' => '3',
            'waves' => '11',
            'max_danger_rate' => '200.0',
            'avg_golden' => '12.5000000000000000',
            'max_golden' => '20',
        ]);

        $this->assertSame('Player', $stats->name);
        $this->assertSame('1234', $stats->number);
        $this->assertSame(4, $stats->jobs);
        $this->assertSame(3, $stats->cleared);
        $this->assertSame(11, $stats->waves);
        $this->assertSame('200.0', $stats->maxDangerRate);
        $this->assertSame('12.5000000000000000', $stats->avgGolden);
        $this->assertSame(20, $stats->maxGolden);
    }

    public function testFromRowCountsUnknownWavesAsZero(): void
    {
        $this->assertSame(0, PlayerStats::fromRow([...self::row(), 'waves' => null])->waves);
    }

    public function testFromRowRejectsMissingName(): void
    {
        $this->expectException(TypeError::class);
        PlayerStats::fromRow([...self::row(), 'name' => null]);
    }

    public function testRatesPerJob(): void
    {
        $stats = PlayerStats::fromRow([...self::row(), 'jobs' => 4, 'cleared' => 3, 'waves' => 10]);

        $this->assertSame(0.75, $stats->clearRate());
        $this->assertSame(2.5, $stats->wavesPerJob());
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(): array
    {
        return [
            'name' => 'Player',
            'number' => '1234',
            'jobs' => 1,
            'cleared' => 0,
            'waves' => 1,
            'max_danger_rate' => null,
            'clear_danger_rate' => null,
            'total_golden_result' => null,
            'avg_golden_result' => null,
            'max_golden_result' => null,
            'total_golden' => null,
            'avg_golden' => null,
            'max_golden' => null,
            'total_rescue' => null,
            'avg_rescue' => null,
            'total_rescued' => null,
            'avg_rescued' => null,
            'total_boss' => null,
            'avg_boss' => null,
        ];
    }
}
