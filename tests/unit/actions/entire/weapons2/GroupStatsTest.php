<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\entire\weapons2;

use Codeception\Test\Unit;
use app\actions\entire\KeyName;
use app\actions\entire\weapons2\GroupStats;
use app\actions\entire\weapons2\WeaponEntry;

use function array_map;
use function pow;

final class GroupStatsTest extends Unit
{
    public function testGroupsWithoutPlayersAreListed(): void
    {
        $result = GroupStats::aggregate(
            [self::weapon('a', 'Shooter', count: 4, kills: 8, deaths: 4, specials: 2, wins: 2)],
            10,
            static fn (WeaponEntry $w): KeyName => $w->type,
            [new KeyName('Shooter', 'Shooter'), new KeyName('Roller', 'Roller')],
        );

        $this->assertSame(['Shooter', 'Roller'], array_map(static fn (GroupStats $g): string => $g->key, $result));

        $empty = $result[1];
        $this->assertSame(0, $empty->count);
        $this->assertNull($empty->avg_kill);
        $this->assertNull($empty->wp);
        $this->assertNull($empty->kill_ratio);
        $this->assertNull($empty->encounter_4);
    }

    public function testSumsAndRatesAreOfTheWholeGroup(): void
    {
        // avgKill etc. of each weapon are per kd_available, and must not be carried over to the group
        $result = GroupStats::aggregate(
            [
                self::weapon('a', 'Shooter', count: 6, kills: 18, deaths: 12, specials: 6, wins: 3, avgKill: 9.0),
                self::weapon('b', 'Shooter', count: 4, kills: 2, deaths: 8, specials: 4, wins: 1, avgKill: 9.0),
            ],
            20,
            static fn (WeaponEntry $w): KeyName => $w->type,
        );

        $this->assertCount(1, $result);
        $group = $result[0];
        $this->assertSame('Shooter', $group->key);
        $this->assertSame(10, $group->count);
        $this->assertSame(20, $group->sum_kill);
        $this->assertSame(20, $group->sum_death);
        $this->assertSame(10, $group->sum_special);
        $this->assertSame(4, $group->win_count);
        $this->assertEqualsWithDelta(2.0, $group->avg_kill, 1e-9);
        $this->assertEqualsWithDelta(2.0, $group->avg_death, 1e-9);
        $this->assertEqualsWithDelta(1.0, $group->avg_special, 1e-9);
        $this->assertEqualsWithDelta(40.0, $group->wp, 1e-9);
        $this->assertEqualsWithDelta(1.0, $group->kill_ratio, 1e-9);

        $rate = 10 / 20;
        $this->assertEqualsWithDelta($rate * 100, $group->encounter_r, 1e-9);
        $this->assertEqualsWithDelta(100 * (1 - pow(1 - $rate, 3)), $group->encounter_3, 1e-9);
        $this->assertEqualsWithDelta(100 * (1 - pow(1 - $rate, 4)), $group->encounter_4, 1e-9);
    }

    public function testKillRatioWithoutDeaths(): void
    {
        $result = GroupStats::aggregate(
            [
                self::weapon('a', 'Killer', count: 1, kills: 3, deaths: 0, specials: 0, wins: 1),
                self::weapon('b', 'Pacifist', count: 1, kills: 0, deaths: 0, specials: 0, wins: 0),
            ],
            2,
            static fn (WeaponEntry $w): KeyName => $w->type,
        );

        $this->assertSame(99.99, $result[0]->kill_ratio);
        $this->assertSame('Pacifist', $result[1]->key);
        $this->assertNull($result[1]->kill_ratio);
    }

    public function testWithoutTotalPlayers(): void
    {
        $result = GroupStats::aggregate(
            [self::weapon('a', 'Shooter', count: 4, kills: 8, deaths: 4, specials: 2, wins: 2)],
            0,
            static fn (WeaponEntry $w): KeyName => $w->type,
        );

        $this->assertSame(4, $result[0]->count);
        $this->assertEqualsWithDelta(50.0, $result[0]->wp, 1e-9);
        $this->assertNull($result[0]->encounter_r);
        $this->assertNull($result[0]->encounter_3);
        $this->assertNull($result[0]->encounter_4);
    }

    public function testOrder(): void
    {
        $result = GroupStats::aggregate(
            [
                // Same count, win % and kills: more deaths first, then by name
                self::weapon('a', 'Low deaths', count: 2, kills: 2, deaths: 2, specials: 0, wins: 1),
                self::weapon('b', 'High deaths', count: 2, kills: 2, deaths: 4, specials: 0, wins: 1),
                self::weapon('c', 'Name 10', count: 2, kills: 2, deaths: 2, specials: 0, wins: 1),
                self::weapon('d', 'Name 9', count: 2, kills: 2, deaths: 2, specials: 0, wins: 1),
                // More kills, then higher win %, then more players
                self::weapon('e', 'More kills', count: 2, kills: 4, deaths: 2, specials: 0, wins: 1),
                self::weapon('f', 'Higher wp', count: 2, kills: 0, deaths: 2, specials: 0, wins: 2),
                self::weapon('g', 'More players', count: 3, kills: 0, deaths: 2, specials: 0, wins: 0),
            ],
            20,
            static fn (WeaponEntry $w): KeyName => $w->type,
        );

        $this->assertSame(
            ['More players', 'Higher wp', 'More kills', 'High deaths', 'Low deaths', 'Name 9', 'Name 10'],
            array_map(static fn (GroupStats $g): string => $g->name, $result),
        );
    }

    private static function weapon(
        string $key,
        string $type,
        int $count,
        int $kills,
        int $deaths,
        int $specials,
        int $wins,
        float $avgKill = 0.0,
    ): WeaponEntry {
        $group = new KeyName($type, $type);
        return new WeaponEntry(
            subweapon: $group,
            special: $group,
            type: $group,
            category: $group,
            key: $key,
            name: $key,
            count: $count,
            avg_kill: $avgKill,
            sum_kill: $kills,
            kill_per_min: 0.0,
            avg_death: 0.0,
            sum_death: $deaths,
            death_per_min: 0.0,
            kill_ratio: null,
            wp: 0.0,
            win_count: $wins,
            avg_inked: 0.0,
            inked_per_min: 0.0,
            avg_special: 0.0,
            special_per_min: 0.0,
            sum_special: $specials,
            ink_performance: null,
        );
    }
}
