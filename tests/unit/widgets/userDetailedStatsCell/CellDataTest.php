<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\widgets\userDetailedStatsCell;

use Codeception\Test\Unit;
use TypeError;
use app\components\widgets\userDetailedStatsCell\CellData;

final class CellDataTest extends Unit
{
    public function testFromRowReadsTheColumns(): void
    {
        $cell = CellData::fromRow([
            'map_key' => 'arowana',
            'rule_key' => 'nawabari',
            'win' => 3,
            'lose' => '2',
            'win_ko' => 0,
            'lose_ko' => 0,
            'win_to' => 0,
            'lose_to' => 0,
            'battles_kd' => 5,
            'kill_sum' => 20,
            'death_sum' => 10,
            'kill_sum_kd' => 18,
            'death_sum_kd' => 9,
            'battles_pt' => 5,
            'point_sum' => 5000,
            'point_max' => 1500,
            'battles_time' => 5,
            'time_sum' => '900.500000',
            'kill_sum_time' => 12,
            'death_sum_time' => 6,
        ]);

        $this->assertSame(3, $cell->win);
        $this->assertSame(2, $cell->lose);
        $this->assertSame(20, $cell->kill_sum);
        $this->assertSame(18, $cell->kill_sum_kd);
        $this->assertSame(9, $cell->death_sum_kd);
        $this->assertSame(1500, $cell->point_max);
        $this->assertSame(900.5, $cell->time_sum);
        $this->assertSame(12, $cell->kill_sum_time);
        $this->assertSame(6, $cell->death_sum_time);
    }

    public function testFromRowRejectsAMissingCount(): void
    {
        $this->expectException(TypeError::class);

        CellData::fromRow([...self::zeroRow(), 'kill_sum' => null]);
    }

    public function testEmptyHasNoBattles(): void
    {
        $cell = CellData::empty();

        $this->assertSame(0, $cell->win);
        $this->assertSame(0, $cell->lose);
        $this->assertSame(0, $cell->point_max);
        $this->assertSame(0.0, $cell->time_sum);
        $this->assertSame(0, $cell->kill_sum_time);
    }

    /**
     * @return array<string, int>
     */
    private static function zeroRow(): array
    {
        return [
            'win' => 0,
            'lose' => 0,
            'win_ko' => 0,
            'lose_ko' => 0,
            'win_to' => 0,
            'lose_to' => 0,
            'battles_kd' => 0,
            'kill_sum' => 0,
            'death_sum' => 0,
            'kill_sum_kd' => 0,
            'death_sum_kd' => 0,
            'battles_pt' => 0,
            'point_sum' => 0,
            'point_max' => 0,
            'battles_time' => 0,
            'time_sum' => 0,
            'kill_sum_time' => 0,
            'death_sum_time' => 0,
        ];
    }
}
