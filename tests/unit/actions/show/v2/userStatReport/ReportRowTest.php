<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\show\v2\userStatReport;

use Codeception\Test\Unit;
use DateTimeImmutable;
use DateTimeZone;
use TypeError;
use ValueError;
use app\actions\show\v2\userStatReport\ReportRow;

use function array_map;
use function usort;

final class ReportRowTest extends Unit
{
    public function testFromRowReadsTheColumns(): void
    {
        $row = self::fromRow(self::row());

        $this->assertEquals(new DateTimeImmutable('2018-03-04T00:00:00+09:00'), $row->date);
        $this->assertSame('Asia/Tokyo', $row->date->getTimezone()->getName());
        $this->assertSame(1, $row->lobbyId);
        $this->assertSame('standard', $row->lobbyKey);
        $this->assertSame(2, $row->modeId);
        $this->assertSame('gachi', $row->modeKey);
        $this->assertSame(3, $row->ruleId);
        $this->assertSame('area', $row->ruleKey);
        $this->assertSame('Splat Zones', $row->ruleName);
        $this->assertNull($row->teamId);
        $this->assertSame('battera', $row->mapKey);
        $this->assertSame('The Reef', $row->mapName);
        $this->assertSame('wakaba', $row->weaponKey);
        $this->assertSame('Splattershot Jr.', $row->weaponName);
        $this->assertSame('2.2.0', $row->versionTag);
        $this->assertSame('2.2.0', $row->versionName);
        $this->assertSame(10, $row->battles);
        $this->assertSame(6, $row->wins);
        $this->assertSame(40, $row->killsForRatio);
        $this->assertSame(20, $row->deathsForRatio);
        $this->assertSame('4.0000000000000000', $row->kill->avg);
        $this->assertSame(7, $row->death->max);
        $this->assertSame(5.5, $row->killOrAssist->median);
        $this->assertSame(3, $row->special->mode);
    }

    public function testFromRowRejectsMissingValues(): void
    {
        $this->expectException(TypeError::class);
        self::fromRow([...self::row(), 'battles' => null]);
    }

    public function testFromRowRejectsAnInvalidDate(): void
    {
        $this->expectException(ValueError::class);
        self::fromRow([...self::row(), 'date' => '2018-02-30']);
    }

    public function testCompareOrdersByNewestDateThenLobbyModeTeamRuleStageAndWeapon(): void
    {
        $rows = [
            self::fromRow([...self::row(), 'weapon_name' => 'Splattershot Jr.']),
            self::fromRow([...self::row(), 'weapon_name' => 'Aerospray MG']),
            self::fromRow([...self::row(), 'map_name' => 'Arowana Mall']),
            self::fromRow([...self::row(), 'rule_id' => 2]),
            self::fromRow([...self::row(), 'team_id' => 'abc']),
            self::fromRow([...self::row(), 'mode_id' => 1]),
            self::fromRow([...self::row(), 'lobby_id' => 0]),
            self::fromRow([...self::row(), 'date' => '2018-03-05']),
        ];
        usort($rows, ReportRow::compare(...));

        $this->assertSame(
            [
                '2018-03-05',
                'lobby 0',
                'mode 1',
                'rule 2',
                'Arowana Mall',
                'Aerospray MG',
                'Splattershot Jr.',
                'team abc',
            ],
            array_map(
                static fn (ReportRow $row): string => match (true) {
                    $row->date->format('Y-m-d') !== '2018-03-04' => $row->date->format('Y-m-d'),
                    $row->lobbyId !== 1 => "lobby {$row->lobbyId}",
                    $row->modeId !== 2 => "mode {$row->modeId}",
                    $row->teamId !== null => "team {$row->teamId}",
                    $row->ruleId !== 3 => "rule {$row->ruleId}",
                    $row->mapName !== 'The Reef' => $row->mapName,
                    default => $row->weaponName,
                },
                $rows,
            ),
        );
    }

    public function testCompareOrdersTheVersionsLastAndNewestFirst(): void
    {
        $rows = [
            self::fromRow([...self::row(), 'version_tag' => '3.2.0']),
            self::fromRow([...self::row(), 'version_tag' => '3.10.0']),
            self::fromRow([...self::row(), 'version_tag' => '3.1.0']),
        ];
        usort($rows, ReportRow::compare(...));

        $this->assertSame(
            ['3.10.0', '3.2.0', '3.1.0'],
            array_map(static fn (ReportRow $row): string => $row->versionTag, $rows),
        );
    }

    public function testLobbyNameNamesTheBattleType(): void
    {
        $name = static fn (string $lobby, string $mode, string $rule = 'area', string $version = '2.2.0'): string => self::fromRow([
            ...self::row(),
            'lobby_key' => $lobby,
            'mode_key' => $mode,
            'rule_key' => $rule,
            'version_tag' => $version,
        ])->lobbyName();

        $this->assertSame('Regular Battle', $name('standard', 'regular', 'nawabari'));
        $this->assertSame('Ranked Battle', $name('standard', 'gachi'));
        $this->assertSame('Splatfest (Solo)', $name('standard', 'fest', 'nawabari', '3.2.0'));
        $this->assertSame('Splatfest (Pro)', $name('standard', 'fest', 'nawabari', '4.0.0'));
        $this->assertSame('Splatfest (Normal)', $name('fest_normal', 'fest', 'nawabari'));
        $this->assertSame('League Battle (Twin)', $name('squad_2', 'gachi'));
        $this->assertSame('League Battle (Quad)', $name('squad_4', 'gachi'));
        $this->assertSame('Splatfest (Team)', $name('squad_4', 'fest', 'nawabari'));
        $this->assertSame('unknown', $name('unknown', 'gachi'));
    }

    public function testRuleFilterJoinsTheLobbyTheModeAndTheRule(): void
    {
        $this->assertSame('standard-gachi-area', self::fromRow(self::row())->ruleFilter());
    }

    public function testWinRate(): void
    {
        $this->assertSame(0.6, self::fromRow(self::row())->winRate());
        $this->assertNull(self::fromRow([...self::row(), 'battles' => 0, 'wins' => 0])->winRate());
    }

    public function testKillRatioUsesTheBattlesThatHaveBothTheKillsAndTheDeaths(): void
    {
        $this->assertSame(2.0, self::fromRow(self::row())->killRatio());
        $this->assertSame(
            99.99,
            self::fromRow([...self::row(), 'deaths_for_ratio' => 0])->killRatio(),
        );
    }

    public function testCompareOrdersTheNamesInTheOrderOfTheLanguage(): void
    {
        $rows = [
            self::fromRow([...self::row(), 'map_name' => 'Zebra']),
            self::fromRow([...self::row(), 'map_name' => 'Éclair']),
            self::fromRow([...self::row(), 'map_name' => 'Abc', 'weapon_name' => 'Zap']),
            self::fromRow([...self::row(), 'map_name' => 'Abc', 'weapon_name' => 'Épée']),
        ];
        usort($rows, ReportRow::compare(...));

        $this->assertSame(
            ['Abc Épée', 'Abc Zap', 'Éclair', 'Zebra'],
            array_map(
                static fn (ReportRow $row): string => $row->mapName === 'Abc'
                    ? "{$row->mapName} {$row->weaponName}"
                    : $row->mapName,
                $rows,
            ),
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function fromRow(array $row): ReportRow
    {
        return ReportRow::fromRow($row, new DateTimeZone('Asia/Tokyo'));
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(): array
    {
        return [
            'date' => '2018-03-04',
            'lobby_id' => 1,
            'lobby_key' => 'standard',
            'mode_id' => 2,
            'mode_key' => 'gachi',
            'rule_id' => 3,
            'rule_key' => 'area',
            'rule_name' => 'Splat Zones',
            'team_id' => null,
            'map_key' => 'battera',
            'map_name' => 'The Reef',
            'weapon_key' => 'wakaba',
            'weapon_name' => 'Splattershot Jr.',
            'version_tag' => '2.2.0',
            'version_name' => '2.2.0',
            'battles' => 10,
            'wins' => 6,
            'kills_for_ratio' => 40,
            'deaths_for_ratio' => 20,
            'avg_kill_or_assist' => '5.0000000000000000',
            'avg_kill' => '4.0000000000000000',
            'avg_death' => '2.0000000000000000',
            'avg_special' => '2.5000000000000000',
            'min_kill_or_assist' => 1,
            'min_kill' => 0,
            'min_death' => 0,
            'min_special' => 0,
            'max_kill_or_assist' => 10,
            'max_kill' => 9,
            'max_death' => 7,
            'max_special' => 5,
            'med_kill_or_assist' => 5.5,
            'med_kill' => 4.0,
            'med_death' => 2.0,
            'med_special' => 2.5,
            'mod_kill_or_assist' => 6,
            'mod_kill' => 4,
            'mod_death' => 2,
            'mod_special' => 3,
        ];
    }
}
