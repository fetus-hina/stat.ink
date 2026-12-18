<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\show\userStatReport;

use Codeception\Test\Unit;
use DateTimeImmutable;
use DateTimeZone;
use ValueError;
use app\actions\show\userStatReport\ReportRow;

use function array_map;
use function usort;

final class ReportRowTest extends Unit
{
    public function testFromRowReadsTheColumns(): void
    {
        $tz = new DateTimeZone('Asia/Tokyo');
        $row = ReportRow::fromRow(
            [
                'date' => '2016-05-03',
                'lobby_id' => 1,
                'lobby_key' => 'standard',
                'lobby_name' => 'Solo Queue',
                'rule_key' => 'nawabari',
                'rule_name' => 'Turf War',
                'map_key' => 'arowana',
                'map_name' => 'Arowana Mall',
                'weapon_key' => 'wakaba',
                'weapon_name' => 'Splattershot Jr.',
                'battles' => 3,
                'wins' => '2',
                'kill' => 10,
                'death' => 5,
            ],
            $tz,
        );

        $this->assertSame('2016-05-03 00:00:00 Asia/Tokyo', $row->date->format('Y-m-d H:i:s e'));
        $this->assertSame(1, $row->lobby_id);
        $this->assertSame('arowana', $row->map_key);
        $this->assertSame(3, $row->battles);
        $this->assertSame(2, $row->wins);
    }

    public function testFromRowRejectsAnInvalidDate(): void
    {
        $this->expectException(ValueError::class);

        ReportRow::fromRow(
            [...self::columns(), 'date' => '2016-05'],
            new DateTimeZone('Asia/Tokyo'),
        );
    }

    public function testRates(): void
    {
        $row = self::row(battles: 4, wins: 3, kill: 10, death: 5);

        $this->assertEqualsWithDelta(0.75, $row->winRate(), 1e-9);
        $this->assertEqualsWithDelta(2.5, $row->killsPerBattle(), 1e-9);
        $this->assertEqualsWithDelta(1.25, $row->deathsPerBattle(), 1e-9);
        $this->assertEqualsWithDelta(2.0, $row->killRatio(), 1e-9);
    }

    public function testRatesWithoutBattles(): void
    {
        $row = self::row(battles: 0, wins: 0, kill: 0, death: 0);

        $this->assertNull($row->winRate());
        $this->assertNull($row->killsPerBattle());
        $this->assertNull($row->deathsPerBattle());
        $this->assertNull($row->killRatio());
    }

    public function testKillRatioWithoutDeaths(): void
    {
        $this->assertSame(99.99, self::row(battles: 1, wins: 1, kill: 3, death: 0)->killRatio());
    }

    public function testCompare(): void
    {
        $rows = [
            self::row(date: '2016-05-02', lobby: 1, rule: 'B', map: 'A', weapon: 'A'),
            self::row(date: '2016-05-03', lobby: 2, rule: 'A', map: 'A', weapon: 'A'),
            self::row(date: '2016-05-03', lobby: 1, rule: 'B', map: 'A', weapon: 'A'),
            self::row(date: '2016-05-03', lobby: 1, rule: 'A', map: 'B', weapon: 'A'),
            self::row(date: '2016-05-03', lobby: 1, rule: 'A', map: 'A', weapon: 'B'),
            self::row(date: '2016-05-03', lobby: 1, rule: 'A', map: 'A', weapon: 'A'),
        ];
        usort($rows, ReportRow::compare(...));

        $this->assertSame(
            [
                '2016-05-03 1 A A A',
                '2016-05-03 1 A A B',
                '2016-05-03 1 A B A',
                '2016-05-03 1 B A A',
                '2016-05-03 2 A A A',
                '2016-05-02 1 B A A',
            ],
            array_map(
                static fn (ReportRow $row): string => $row->date->format('Y-m-d') . ' ' . $row->lobby_id
                    . ' ' . $row->rule_name . ' ' . $row->map_name . ' ' . $row->weapon_name,
                $rows,
            ),
        );
    }

    public function testCompareOrdersTheNamesInTheOrderOfTheLanguage(): void
    {
        $rows = [
            self::row(rule: 'Zone', map: 'A', weapon: 'A'),
            self::row(rule: 'Éclair', map: 'A', weapon: 'A'),
            self::row(rule: 'A', map: 'Zebra', weapon: 'A'),
            self::row(rule: 'A', map: 'Étang', weapon: 'A'),
            self::row(rule: 'A', map: 'A', weapon: 'Zap'),
            self::row(rule: 'A', map: 'A', weapon: 'Épée'),
        ];
        usort($rows, ReportRow::compare(...));

        $this->assertSame(
            ['A A Épée', 'A A Zap', 'A Étang A', 'A Zebra A', 'Éclair A A', 'Zone A A'],
            array_map(
                static fn (ReportRow $row): string => "{$row->rule_name} {$row->map_name} {$row->weapon_name}",
                $rows,
            ),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function columns(): array
    {
        return [
            'date' => '2016-05-03',
            'lobby_id' => 1,
            'lobby_key' => 'standard',
            'lobby_name' => 'Solo Queue',
            'rule_key' => 'nawabari',
            'rule_name' => 'Turf War',
            'map_key' => 'arowana',
            'map_name' => 'Arowana Mall',
            'weapon_key' => 'wakaba',
            'weapon_name' => 'Splattershot Jr.',
            'battles' => 1,
            'wins' => 1,
            'kill' => 1,
            'death' => 1,
        ];
    }

    private static function row(
        string $date = '2016-05-03',
        int $lobby = 1,
        string $rule = 'Turf War',
        string $map = 'Arowana Mall',
        string $weapon = 'Splattershot Jr.',
        int $battles = 1,
        int $wins = 1,
        int $kill = 1,
        int $death = 1,
    ): ReportRow {
        return new ReportRow(
            date: new DateTimeImmutable($date, new DateTimeZone('Asia/Tokyo')),
            lobby_id: $lobby,
            lobby_key: 'standard',
            lobby_name: 'Solo Queue',
            rule_key: 'nawabari',
            rule_name: $rule,
            map_key: 'arowana',
            map_name: $map,
            weapon_key: 'wakaba',
            weapon_name: $weapon,
            battles: $battles,
            wins: $wins,
            kill: $kill,
            death: $death,
        );
    }
}
