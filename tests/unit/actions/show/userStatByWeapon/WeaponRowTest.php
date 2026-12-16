<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\show\userStatByWeapon;

use Codeception\Test\Unit;
use TypeError;
use app\actions\show\userStatByWeapon\WeaponRow;
use app\components\helpers\KillRatio;

final class WeaponRowTest extends Unit
{
    public function testFromRowReadsTheColumns(): void
    {
        $row = WeaponRow::fromRow([
            'weapon_key' => 'wakaba',
            'weapon_name' => 'Splattershot Jr.',
            'battles' => 4,
            'battles_win' => '3',
            'kills' => 10,
            'deaths' => 5,
            'kd_available' => 2,
        ]);

        $this->assertSame('wakaba', $row->weapon_key);
        $this->assertSame('Splattershot Jr.', $row->weapon_name);
        $this->assertSame(4, $row->battles);
        $this->assertSame(3, $row->battles_win);
        $this->assertSame(2, $row->kd_available);
    }

    public function testFromRowRejectsAMissingCount(): void
    {
        $this->expectException(TypeError::class);

        WeaponRow::fromRow([
            'weapon_key' => 'wakaba',
            'weapon_name' => 'Splattershot Jr.',
            'battles' => null,
            'battles_win' => 0,
            'kills' => 0,
            'deaths' => 0,
            'kd_available' => 0,
        ]);
    }

    public function testRatesKeepIntegersForTheSortValues(): void
    {
        $row = self::row(battles: 4, wins: 2, kills: 8, deaths: 4, kdAvailable: 4);

        $this->assertSame(0.5, $row->winRate());
        $this->assertSame(2, $row->killsPerBattle());
        $this->assertSame(1, $row->deathsPerBattle());
        $this->assertSame(2.0, $row->killRatio());
    }

    public function testRatesWithoutKillsAndDeaths(): void
    {
        $row = self::row(battles: 3, wins: 1, kills: 0, deaths: 0, kdAvailable: 0);

        $this->assertNull($row->killsPerBattle());
        $this->assertNull($row->deathsPerBattle());
        $this->assertNull($row->killRatio());
    }

    public function testKillRatioWithoutDeaths(): void
    {
        $this->assertSame(KillRatio::INFINITY, self::row(kills: 3, deaths: 0, kdAvailable: 1)->killRatio());
        $this->assertNull(self::row(kills: 0, deaths: 0, kdAvailable: 1)->killRatio());
    }

    private static function row(
        int $battles = 1,
        int $wins = 1,
        int $kills = 1,
        int $deaths = 1,
        int $kdAvailable = 1,
    ): WeaponRow {
        return new WeaponRow(
            weapon_key: 'wakaba',
            weapon_name: 'Splattershot Jr.',
            battles: $battles,
            battles_win: $wins,
            kills: $kills,
            deaths: $deaths,
            kd_available: $kdAvailable,
        );
    }
}
