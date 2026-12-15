<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\entire\weaponsUse;

use Codeception\Test\Unit;
use app\actions\entire\weaponsUse\WeekUses;

use function array_keys;

final class WeekUsesTest extends Unit
{
    public function testFromRowReadsTheWeekAndTheSelectedWeapons(): void
    {
        $week = WeekUses::fromRow([
            'isoyear' => 2016,
            'isoweek' => '3',
            'battles' => '1000',
            'w1' => '250',
            'b1' => '1000',
            'w3' => '30',
            'b3' => '400',
        ]);

        $this->assertSame('2016-01-18', $week->weekStart->format('Y-m-d'));
        $this->assertSame([1, 3], array_keys($week->weapons));
        $this->assertSame(['uses' => 250, 'battles' => 1000], $week->weapons[1]);
        $this->assertSame(['uses' => 30, 'battles' => 400], $week->weapons[3]);
    }

    public function testUsePctIsThePercentageOfTheBattles(): void
    {
        $week = WeekUses::fromRow([
            'isoyear' => 2016,
            'isoweek' => 3,
            'w1' => 250,
            'b1' => 1000,
            'w2' => 1,
            'b2' => 3,
        ]);

        // An integer when it divides, as the chart data has been
        $this->assertSame(25, $week->usePct(1));
        $this->assertSame(100 / 3, $week->usePct(2));
    }

    public function testUsePctIsNullWithoutBattles(): void
    {
        $week = WeekUses::fromRow(['isoyear' => 2016, 'isoweek' => 3, 'w1' => 0, 'b1' => 0]);

        $this->assertNull($week->usePct(1));
    }

    public function testUsePctIsNullForAWeaponNotSelected(): void
    {
        $week = WeekUses::fromRow(['isoyear' => 2016, 'isoweek' => 3, 'w1' => 1, 'b1' => 2]);

        $this->assertNull($week->usePct(2));
    }
}
