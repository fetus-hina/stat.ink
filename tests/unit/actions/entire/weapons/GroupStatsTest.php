<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\entire\weapons;

use Codeception\Test\Unit;
use app\actions\entire\KeyName;
use app\actions\entire\weapons\GroupStats;
use app\actions\entire\weapons\WeaponEntry;

use function array_map;
use function pow;

final class GroupStatsTest extends Unit
{
    public function testGroupsWithoutPlayersAreListed(): void
    {
        $result = GroupStats::aggregate(
            [self::weapon('a', 'Bomb', count: 4, kills: 8, deaths: 4, wins: 2)],
            10,
            static fn (WeaponEntry $w): KeyName => $w->subweapon,
            [new KeyName('Bomb', 'Bomb'), new KeyName('Mine', 'Mine')],
        );

        $this->assertSame(['Bomb', 'Mine'], array_map(static fn (GroupStats $g): string => $g->name, $result));

        $empty = $result[1];
        $this->assertSame(0, $empty->count);
        $this->assertNull($empty->avg_kill);
        $this->assertNull($empty->wp);
        $this->assertNull($empty->kr);
        $this->assertNull($empty->encounter_4);
    }

    public function testSumsAndRates(): void
    {
        $result = GroupStats::aggregate(
            [
                self::weapon('a', 'Bomb', count: 6, kills: 18, deaths: 12, wins: 3),
                self::weapon('b', 'Bomb', count: 4, kills: 2, deaths: 8, wins: 1),
            ],
            20,
            static fn (WeaponEntry $w): KeyName => $w->subweapon,
        );

        $this->assertCount(1, $result);
        $group = $result[0];
        $this->assertSame(10, $group->count);
        $this->assertSame(20, $group->sum_kill);
        $this->assertSame(20, $group->sum_death);
        $this->assertSame(4, $group->win_count);
        $this->assertEqualsWithDelta(2.0, $group->avg_kill, 1e-9);
        $this->assertEqualsWithDelta(2.0, $group->avg_death, 1e-9);
        $this->assertEqualsWithDelta(1.0, $group->kr, 1e-9);

        // Rates are fractions, not percentages
        $this->assertEqualsWithDelta(0.4, $group->wp, 1e-9);
        $rate = 10 / 20;
        $this->assertEqualsWithDelta($rate, $group->encounter_r, 1e-9);
        $this->assertEqualsWithDelta(1 - pow(1 - $rate, 3), $group->encounter_3, 1e-9);
        $this->assertEqualsWithDelta(1 - pow(1 - $rate, 4), $group->encounter_4, 1e-9);
    }

    public function testOrder(): void
    {
        $result = GroupStats::aggregate(
            [
                // Same count, win % and kills: more deaths first, then by name
                self::weapon('a', 'Low deaths', count: 2, kills: 2, deaths: 2, wins: 1),
                self::weapon('b', 'High deaths', count: 2, kills: 2, deaths: 4, wins: 1),
                self::weapon('c', 'Name 10', count: 2, kills: 2, deaths: 2, wins: 1),
                self::weapon('d', 'Name 9', count: 2, kills: 2, deaths: 2, wins: 1),
                // More kills, then higher win %, then more players
                self::weapon('e', 'More kills', count: 2, kills: 4, deaths: 2, wins: 1),
                self::weapon('f', 'Higher wp', count: 2, kills: 0, deaths: 2, wins: 2),
                self::weapon('g', 'More players', count: 3, kills: 0, deaths: 2, wins: 0),
            ],
            20,
            static fn (WeaponEntry $w): KeyName => $w->subweapon,
            // Groups without players come last
            [new KeyName('Empty', 'Empty')],
        );

        $this->assertSame(
            ['More players', 'Higher wp', 'More kills', 'High deaths', 'Low deaths', 'Name 9', 'Name 10', 'Empty'],
            array_map(static fn (GroupStats $g): string => $g->name, $result),
        );
    }

    public function testWithoutTotalPlayers(): void
    {
        $result = GroupStats::aggregate(
            [self::weapon('a', 'Bomb', count: 4, kills: 8, deaths: 4, wins: 2)],
            0,
            static fn (WeaponEntry $w): KeyName => $w->subweapon,
        );

        $this->assertSame(4, $result[0]->count);
        $this->assertEqualsWithDelta(0.5, $result[0]->wp, 1e-9);
        $this->assertNull($result[0]->encounter_r);
        $this->assertNull($result[0]->encounter_3);
        $this->assertNull($result[0]->encounter_4);
    }

    private static function weapon(string $key, string $sub, int $count, int $kills, int $deaths, int $wins): WeaponEntry
    {
        $group = new KeyName($sub, $sub);
        return new WeaponEntry(
            subweapon: $group,
            special: $group,
            key: $key,
            name: $key,
            count: $count,
            avg_kill: null,
            sum_kill: $kills,
            avg_death: null,
            sum_death: $deaths,
            kr: null,
            wp: null,
            win_count: $wins,
            avg_inked: null,
        );
    }
}
