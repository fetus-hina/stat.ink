<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\salmon\v3\stats\schedule;

use Codeception\Test\Unit;
use app\actions\salmon\v3\stats\schedule\Salmon3Summary;

final class Salmon3SummaryTest extends Unit
{
    public function testFromRowReadsTheCountsAndTheStatsOfEachValue(): void
    {
        $summary = Salmon3Summary::fromRow([
            'count' => 10,
            'cleared' => '7',
            'avg_waves' => '2.7000000000000000',
            'max_danger_rate' => '333.0',
            'king_appears' => '6',
            'king_defeated' => '4',
            'total_gold_scale' => '3',
            'total_silver_scale' => '12',
            'total_bronze_scale' => '25',
            'max_golden' => 150,
            'total_golden' => '1200',
            'avg_golden' => '120.0000000000000000',
            'sd_golden' => 15.5,
            'max_golden_individual' => 40,
            'total_golden_individual' => '300',
            'avg_golden_individual' => '30.0000000000000000',
            'sd_golden_individual' => 5.25,
            'max_power' => 6000,
            'total_power' => '50000',
            'avg_power' => '5000.0000000000000000',
            'sd_power' => 400.0,
            'max_power_individual' => 1500,
            'total_power_individual' => '12000',
            'avg_power_individual' => '1200.0000000000000000',
            'sd_power_individual' => 100.0,
            'total_rescues' => '20',
            'avg_rescues' => '2.0000000000000000',
            'sd_rescues' => 1.5,
            'total_rescued' => '15',
            'avg_rescued' => '1.5000000000000000',
            'sd_rescued' => 1.25,
            'total_defeat_boss' => '90',
            'avg_defeat_boss' => '9.0000000000000000',
            'sd_defeat_boss' => 2.0,
        ]);

        $this->assertSame(10, $summary->count);
        $this->assertSame(7, $summary->cleared);
        $this->assertSame(2.7, $summary->avgWaves);
        $this->assertSame(333.0, $summary->maxDangerRate);
        $this->assertSame(6, $summary->kingAppears);
        $this->assertSame(4, $summary->kingDefeated);
        $this->assertSame(3, $summary->totalGoldScale);
        $this->assertSame(12, $summary->totalSilverScale);
        $this->assertSame(25, $summary->totalBronzeScale);

        $this->assertSame(150, $summary->golden->max);
        $this->assertSame(1200, $summary->golden->total);
        $this->assertSame(120.0, $summary->golden->avg);
        $this->assertSame(15.5, $summary->golden->sd);
        $this->assertSame(40, $summary->goldenIndividual->max);
        $this->assertSame(30.0, $summary->goldenIndividual->avg);
        $this->assertSame(6000, $summary->power->max);
        $this->assertSame(1200.0, $summary->powerIndividual->avg);
        $this->assertSame(20, $summary->rescues->total);
        $this->assertSame(1.5, $summary->rescued->avg);
        $this->assertSame(2.0, $summary->defeatBoss->sd);
        $this->assertNull($summary->rescues->max);
    }

    public function testFromRowOfNoJobsHasZeroCountsAndNoStats(): void
    {
        // An aggregate without GROUP BY returns a row of COUNT(*) = 0 and NULL for the others on no rows
        $summary = Salmon3Summary::fromRow([
            'count' => 0,
            'cleared' => null,
            'avg_waves' => null,
            'max_danger_rate' => null,
            'king_appears' => null,
            'king_defeated' => null,
            'total_gold_scale' => null,
            'max_golden' => null,
            'avg_golden' => null,
        ]);

        $this->assertSame(0, $summary->count);
        $this->assertSame(0, $summary->cleared);
        $this->assertNull($summary->avgWaves);
        $this->assertNull($summary->maxDangerRate);
        $this->assertSame(0, $summary->kingAppears);
        $this->assertSame(0, $summary->kingDefeated);
        $this->assertSame(0, $summary->totalGoldScale);
        $this->assertNull($summary->golden->max);
        $this->assertNull($summary->golden->total);
        $this->assertNull($summary->golden->avg);
        $this->assertNull($summary->defeatBoss->sd);
    }

    public function testClearRateIsTheShareOfTheClearedJobs(): void
    {
        $this->assertSame(0.75, Salmon3Summary::fromRow(['count' => 4, 'cleared' => 3])->clearRate());
        $this->assertNull(Salmon3Summary::fromRow(['count' => 0, 'cleared' => null])->clearRate());
    }

    public function testKingDefeatRateIsTheShareOfTheDefeatedKingSalmonids(): void
    {
        $this->assertSame(
            0.5,
            Salmon3Summary::fromRow(['count' => 4, 'king_appears' => 4, 'king_defeated' => 2])->kingDefeatRate(),
        );
        $this->assertNull(
            Salmon3Summary::fromRow(['count' => 4, 'king_appears' => 0, 'king_defeated' => 0])->kingDefeatRate(),
        );
    }
}
