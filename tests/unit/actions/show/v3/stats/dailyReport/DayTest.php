<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\show\v3\stats\dailyReport;

use Codeception\Test\Unit;
use LogicException;
use app\actions\show\v3\stats\dailyReport\Day;
use app\actions\show\v3\stats\dailyReport\Row;
use app\models\Lobby3;
use app\models\Map3;
use app\models\Rule3;
use app\models\Weapon3;

use function array_map;

final class DayTest extends Unit
{
    public function testBuildListGroupsTheRowsByDateNewestFirst(): void
    {
        $days = Day::buildList(
            [
                self::dailyRow('2022-09-01', 3),
                self::detailRow('2022-09-01', 1, 1, 1, 1, 3),
                self::dailyRow('2022-09-02', 2),
                self::detailRow('2022-09-02', 1, 1, 1, 1, 2),
            ],
            ...self::models(),
        );

        $this->assertSame(['2022-09-02', '2022-09-01'], array_map(static fn (Day $day): string => $day->date, $days));
        $this->assertSame(2, $days[0]->summary->battles);
        $this->assertCount(1, $days[0]->rows);
        $this->assertSame(3, $days[1]->rows[0]->summary->battles);
    }

    public function testBuildListSortsTheRowsOfADay(): void
    {
        $days = Day::buildList(
            [
                self::dailyRow('2022-09-01', 5),
                self::detailRow('2022-09-01', 2, 1, 1, 1, 1),
                self::detailRow('2022-09-01', 1, 2, 1, 1, 1),
                self::detailRow('2022-09-01', 1, 1, 2, 1, 1),
                self::detailRow('2022-09-01', 1, 1, 1, 2, 1),
                self::detailRow('2022-09-01', 1, 1, 1, 1, 1),
            ],
            ...self::models(),
        );

        $this->assertSame(
            [
                'lobby-a rule-a map-a weapon-a',
                'lobby-a rule-a map-a weapon-b',
                'lobby-a rule-a map-b weapon-a',
                'lobby-a rule-b map-a weapon-a',
                'lobby-b rule-a map-a weapon-a',
            ],
            array_map(
                static fn (Row $row): string => "{$row->lobby->key} {$row->rule->key} {$row->map->key} {$row->weapon->key}",
                $days[0]->rows,
            ),
        );
    }

    public function testBuildListKeepsADayWithoutDetails(): void
    {
        $days = Day::buildList([self::dailyRow('2022-09-01', 1)], ...self::models());

        $this->assertCount(1, $days);
        $this->assertSame([], $days[0]->rows);
    }

    public function testBuildListRejectsDetailsWithoutDailyTotal(): void
    {
        $this->expectException(LogicException::class);
        Day::buildList([self::detailRow('2022-09-01', 1, 1, 1, 1, 1)], ...self::models());
    }

    public function testIsDailyTotal(): void
    {
        $this->assertTrue(Day::isDailyTotal(self::dailyRow('2022-09-01', 1)));
        $this->assertFalse(Day::isDailyTotal(self::detailRow('2022-09-01', 1, 1, 1, 1, 1)));
    }

    /**
     * @return array<string, mixed>
     */
    private static function dailyRow(string $date, int $battles): array
    {
        return [
            'is_daily' => 1,
            'date' => $date,
            'lobby_id' => null,
            'rule_id' => null,
            'map_id' => null,
            'weapon_id' => null,
            ...self::counts($battles),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function detailRow(
        string $date,
        int $lobbyId,
        int $ruleId,
        int $mapId,
        int $weaponId,
        int $battles,
    ): array {
        return [
            'is_daily' => 0,
            'date' => $date,
            'lobby_id' => $lobbyId,
            'rule_id' => $ruleId,
            'map_id' => $mapId,
            'weapon_id' => $weaponId,
            ...self::counts($battles),
        ];
    }

    /**
     * @return array<string, int>
     */
    private static function counts(int $battles): array
    {
        return [
            'battles' => $battles,
            'wins' => 0,
            'kills_for_ratio' => 0,
            'deaths_for_ratio' => 0,
        ];
    }

    /**
     * @return array{array<int, Lobby3>, array<int, Rule3>, array<int, Map3>, array<int, Weapon3>, list<string>}
     */
    private static function models(): array
    {
        return [
            [
                1 => new Lobby3(['id' => 1, 'key' => 'lobby-a', 'name' => 'Lobby A', 'rank' => 10]),
                2 => new Lobby3(['id' => 2, 'key' => 'lobby-b', 'name' => 'Lobby B', 'rank' => 20]),
            ],
            [
                1 => new Rule3(['id' => 1, 'key' => 'rule-a', 'name' => 'Rule A', 'rank' => 10]),
                2 => new Rule3(['id' => 2, 'key' => 'rule-b', 'name' => 'Rule B', 'rank' => 20]),
            ],
            [
                1 => new Map3(['id' => 1, 'key' => 'map-a', 'name' => 'Map A']),
                2 => new Map3(['id' => 2, 'key' => 'map-b', 'name' => 'Map B']),
            ],
            [
                1 => new Weapon3(['id' => 1, 'key' => 'weapon-a', 'name' => 'Weapon A']),
                2 => new Weapon3(['id' => 2, 'key' => 'weapon-b', 'name' => 'Weapon B']),
            ],
            [],
        ];
    }
}
