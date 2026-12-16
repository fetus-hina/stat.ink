<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\show\v3\stats\dailyReport;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use TypeError;
use app\actions\show\v3\stats\dailyReport\ColumnStats;
use app\actions\show\v3\stats\dailyReport\Summary;

use function array_keys;

final class SummaryTest extends Unit
{
    public function testFromRowReadsCountsAndColumns(): void
    {
        $summary = Summary::fromRow(
            [
                'battles' => '10',
                'wins' => '6',
                'kills_for_ratio' => '40',
                'deaths_for_ratio' => '20',
                'avg_kill' => '4.5',
                'min_kill' => '0',
                'max_kill' => '12',
                'med_kill' => '4',
                'mod_kill' => '3',
                'sd_kill' => '2.25',
                'avg_inked' => null,
                'min_inked' => null,
                'max_inked' => null,
                'med_inked' => null,
                'mod_inked' => null,
                'sd_inked' => null,
            ],
            ['kill', 'inked'],
        );

        $this->assertSame(10, $summary->battles);
        $this->assertSame(6, $summary->wins);
        $this->assertSame(40, $summary->killsForRatio);
        $this->assertSame(20, $summary->deathsForRatio);
        $this->assertSame(['kill', 'inked'], array_keys($summary->stats));
        $this->assertEquals(new ColumnStats(4.5, 0.0, 12.0, 4.0, 3.0, 2.25), $summary->stats['kill']);
        $this->assertEquals(new ColumnStats(null, null, null, null, null, null), $summary->stats['inked']);
    }

    public function testFromRowRejectsMissingCounts(): void
    {
        $this->expectException(TypeError::class);
        Summary::fromRow(['battles' => '1'], []);
    }

    #[DataProvider('provideWinRates')]
    public function testWinRate(int $battles, int $wins, ?float $expected): void
    {
        $this->assertSame($expected, self::summary(battles: $battles, wins: $wins)->winRate());
    }

    /**
     * @return array<string, array{int, int, ?float}>
     */
    public static function provideWinRates(): array
    {
        return [
            'no battles' => [0, 0, null],
            'some wins' => [4, 1, 0.25],
            'all wins' => [3, 3, 1.0],
        ];
    }

    #[DataProvider('provideKillRatios')]
    public function testKillRatio(int $kills, int $deaths, ?float $expected): void
    {
        $this->assertSame(
            $expected,
            self::summary(killsForRatio: $kills, deathsForRatio: $deaths)->killRatio(),
        );
    }

    /**
     * @return array<string, array{int, int, ?float}>
     */
    public static function provideKillRatios(): array
    {
        return [
            'kills and deaths' => [9, 4, 2.25],
            'deaths only' => [0, 3, 0.0],
            'kills without deaths' => [5, 0, 99.99],
            'neither' => [0, 0, null],
        ];
    }

    private static function summary(
        int $battles = 1,
        int $wins = 0,
        int $killsForRatio = 0,
        int $deathsForRatio = 0,
    ): Summary {
        return new Summary($battles, $wins, $killsForRatio, $deathsForRatio, []);
    }
}
