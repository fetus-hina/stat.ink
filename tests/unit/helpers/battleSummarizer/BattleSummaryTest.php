<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers\battleSummarizer;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use TypeError;
use app\components\helpers\KillRatio;
use app\components\helpers\battleSummarizer\BattleSummary;

final class BattleSummaryTest extends Unit
{
    public function testFromRow(): void
    {
        $summary = BattleSummary::fromRow([
            'battle_count' => 10,
            'wp' => '60.0000000000000000',
            'battle_count_short' => '4',
            'kd_present' => 9,
            'total_kill' => 45,
            'total_death' => 30,
            'median_kill' => 4.5,
            'stddev_inked' => '123.45',
        ]);

        $this->assertSame(10, $summary->battle_count);
        $this->assertSame(4, $summary->battle_count_short);
        $this->assertSame(9, $summary->kd_present);
        $this->assertSame(45, $summary->total_kill);
        $this->assertSame(30, $summary->total_death);

        // Rates and distributions keep the representation of the database
        $this->assertSame('60.0000000000000000', $summary->wp);
        $this->assertSame(4.5, $summary->median_kill);
        $this->assertSame('123.45', $summary->stddev_inked);
    }

    public function testMissingColumnsAreNull(): void
    {
        // Splatoon 1 has only a few columns, and SUM() of no battles is NULL
        $summary = BattleSummary::fromRow([
            'battle_count' => 0,
            'wp' => null,
            'wp_short' => null,
            'total_kill' => null,
            'total_death' => null,
            'kd_present' => null,
        ]);

        $this->assertSame(0, $summary->battle_count);
        $this->assertNull($summary->wp);
        $this->assertNull($summary->kd_present);
        $this->assertNull($summary->win_short);
        $this->assertNull($summary->battle_count_short);
        $this->assertNull($summary->max_inked);
    }

    public function testKillsAndDeathsPerBattle(): void
    {
        $summary = self::kd(kdPresent: 4, kill: 10, death: 6);

        $this->assertSame(2.5, $summary->averageKills());
        $this->assertSame(1.5, $summary->averageDeaths());
        $this->assertSame(10 / 6, $summary->killRatio());
        $this->assertSame(0.625, $summary->killRate());
    }

    public function testNoDeaths(): void
    {
        $summary = self::kd(kdPresent: 2, kill: 3, death: 0);

        $this->assertSame(0.0, $summary->averageDeaths());
        $this->assertSame(KillRatio::INFINITY, $summary->killRatio());
        $this->assertSame(1.0, $summary->killRate());
    }

    public function testNoKillsAndNoDeaths(): void
    {
        $summary = self::kd(kdPresent: 2, kill: 0, death: 0);

        $this->assertSame(0.0, $summary->averageKills());
        $this->assertSame(0.0, $summary->averageDeaths());
        $this->assertNull($summary->killRatio());
        $this->assertNull($summary->killRate());
    }

    #[DataProvider('provideNoBattlesWithKillsAndDeaths')]
    public function testNoBattlesWithKillsAndDeaths(?int $kdPresent, ?int $kill, ?int $death): void
    {
        $summary = self::kd($kdPresent, $kill, $death);

        $this->assertNull($summary->averageKills());
        $this->assertNull($summary->averageDeaths());
        $this->assertNull($summary->killRatio());
        $this->assertNull($summary->killRate());
    }

    /**
     * @return array<string, array{int|null, int|null, int|null}>
     */
    public static function provideNoBattlesWithKillsAndDeaths(): array
    {
        return [
            'no battles' => [null, null, null],
            'no battles with them' => [0, null, null],
        ];
    }

    public function testInvalidValue(): void
    {
        $this->expectException(TypeError::class);
        BattleSummary::fromRow(['battle_count' => 1, 'wp' => 'abc']);
    }

    private static function kd(?int $kdPresent, ?int $kill, ?int $death): BattleSummary
    {
        return BattleSummary::fromRow([
            'battle_count' => 5,
            'kd_present' => $kdPresent,
            'total_kill' => $kill,
            'total_death' => $death,
        ]);
    }
}
