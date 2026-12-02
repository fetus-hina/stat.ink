<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\show\v2\userStatByWeapon;

use Codeception\Test\Unit;
use ValueError;
use app\actions\show\v2\userStatByWeapon\WeaponRow;

final class WeaponRowTest extends Unit
{
    public function testFromRowKeepsTheTypesOfTheColumns(): void
    {
        $row = WeaponRow::fromRow(self::row());

        $this->assertSame(12, $row->weapon_id);
        $this->assertSame('wakaba', $row->weapon_key);
        $this->assertSame(30, $row->battles);
        $this->assertSame(0.6, $row->win_rate);

        $kill = $row->distribution('kill');
        $this->assertSame(28, $kill->count);
        $this->assertSame(175, $kill->sum);
        $this->assertSame(0, $kill->min);
        $this->assertSame(15, $kill->max);
        $this->assertSame(5.5, $kill->med);
        $this->assertSame(6.25, $kill->avg);
        // The percentiles and the standard deviation are kept as the database returns them
        $this->assertSame(1.0, $kill->p5);
        $this->assertSame(3.0, $kill->q1);
        $this->assertSame(9.0, $kill->q3);
        $this->assertSame(13.5, $kill->p95);
        $this->assertSame('3.2015621187164243', $kill->sd);
    }

    public function testFromRowKeepsNulls(): void
    {
        $row = WeaponRow::fromRow([
            ...self::row(),
            'win_rate' => null,
            'n_sp' => 0,
            'sum_sp' => null,
            'min_sp' => null,
            'max_sp' => null,
            'avg_sp' => null,
            'med_sp' => null,
            'p5_sp' => null,
            'q1_sp' => null,
            'q3_sp' => null,
            'p95_sp' => null,
            'sd_sp' => null,
        ]);

        $this->assertNull($row->win_rate);
        $this->assertSame(0, $row->distribution('sp')->count);
        $this->assertNull($row->distribution('sp')->sum);
        $this->assertNull($row->distribution('sp')->avg);
        $this->assertNull($row->distribution('sp')->min);
        $this->assertNull($row->distribution('sp')->sd);
    }

    public function testDistributionRejectsAnUnknownName(): void
    {
        $this->expectException(ValueError::class);

        WeaponRow::fromRow(self::row())->distribution('assist');
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(): array
    {
        $row = [
            'weapon_id' => 12,
            'weapon_key' => 'wakaba',
            'weapon_name' => 'Splattershot Jr.',
            'subweapon_key' => 'splashbomb',
            'subweapon_name' => 'Splat Bomb',
            'special_key' => 'armor',
            'special_name' => 'Ink Armor',
            'battles' => 30,
            'win_rate' => 0.6,
        ];
        foreach (['kill', 'death', 'ka', 'sp'] as $name) {
            $row += [
                "n_{$name}" => 28,
                "sum_{$name}" => 175,
                "min_{$name}" => 0,
                "max_{$name}" => 15,
                "p5_{$name}" => 1.0,
                "q1_{$name}" => 3.0,
                "med_{$name}" => 5.5,
                "q3_{$name}" => 9.0,
                "p95_{$name}" => 13.5,
                "avg_{$name}" => '6.2500000000000000',
                "sd_{$name}" => '3.2015621187164243',
            ];
        }

        return $row;
    }
}
