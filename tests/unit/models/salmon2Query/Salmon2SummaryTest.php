<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\models\salmon2Query;

use Codeception\Test\Unit;
use ValueError;
use app\models\salmon2Query\Salmon2Summary;

use function array_merge;

final class Salmon2SummaryTest extends Unit
{
    public function testFromRowReadsTheCountsAndTheStatsOfEachItem(): void
    {
        $summary = Salmon2Summary::fromRow(array_merge(
            [
                'count' => 10,
                'has_result' => '8',
                'w3_cleared' => '4',
                'w2_cleared' => '6',
                'w1_cleared' => '7',
                'avg_waves' => '2.1250000000000000',
            ],
            self::stats('golden', 8, 120),
            self::stats('power', 8, 6000),
            self::stats('rescue', 8, 30),
            self::stats('death', 8, 20),
        ));

        $this->assertSame(10, $summary->count);
        $this->assertSame(8, $summary->hasResult);
        $this->assertSame(4, $summary->w3Cleared);
        $this->assertSame(6, $summary->w2Cleared);
        $this->assertSame(7, $summary->w1Cleared);
        $this->assertSame('2.1250000000000000', $summary->avgWaves);

        $this->assertSame(8, $summary->golden->avail);
        $this->assertSame(120, $summary->golden->total);
        $this->assertSame(6000, $summary->power->total);
        $this->assertSame(30, $summary->rescue->total);
        $this->assertSame(20, $summary->death->total);

        $golden = $summary->golden;
        $this->assertSame('15.0000000000000000', $golden->avg);
        $this->assertSame(1, $golden->min);
        $this->assertSame(2.5, $golden->pct5);
        $this->assertSame(10.0, $golden->q1);
        $this->assertSame(15.0, $golden->median);
        $this->assertSame(20.0, $golden->q3);
        $this->assertSame(27.5, $golden->pct95);
        $this->assertSame(30, $golden->max);
        $this->assertSame(4.5, $golden->stddev);
    }

    public function testFromRowOfNoJobsHasZeroCountsAndNoStats(): void
    {
        // An aggregate without GROUP BY returns a row of COUNT(*) = 0 and NULL sums on no rows
        $summary = Salmon2Summary::fromRow([
            'count' => 0,
            'has_result' => null,
            'w3_cleared' => null,
            'w2_cleared' => null,
            'w1_cleared' => null,
            'avg_waves' => null,
            'avail_golden' => null,
            'total_golden' => null,
        ]);

        $this->assertSame(0, $summary->count);
        $this->assertSame(0, $summary->hasResult);
        $this->assertSame(0, $summary->w3Cleared);
        $this->assertNull($summary->avgWaves);
        $this->assertSame(0, $summary->golden->avail);
        $this->assertNull($summary->golden->total);
        $this->assertNull($summary->golden->median);
        $this->assertSame(0, $summary->death->avail);
    }

    public function testClearRateIsTheShareOfTheJobsWithTheResult(): void
    {
        $summary = Salmon2Summary::fromRow([
            'count' => 10,
            'has_result' => 8,
            'w3_cleared' => 2,
            'w2_cleared' => 4,
            'w1_cleared' => 6,
        ]);

        $this->assertSame(0.25, $summary->clearRate(3));
        $this->assertSame(0.5, $summary->clearRate(2));
        $this->assertSame(0.75, $summary->clearRate(1));
    }

    public function testClearRateIsNullWithoutResults(): void
    {
        $summary = Salmon2Summary::fromRow(['count' => 2, 'has_result' => 0]);

        $this->assertNull($summary->clearRate(3));
    }

    public function testClearRateRejectsWavesOutOfTheGame(): void
    {
        $summary = Salmon2Summary::fromRow(['count' => 10, 'has_result' => 8]);

        $this->expectException(ValueError::class);
        $summary->clearRate(4);
    }

    /**
     * @return array<string, int|float|string>
     */
    private static function stats(string $suffix, int $avail, int $total): array
    {
        return [
            "avail_{$suffix}" => $avail,
            "total_{$suffix}" => (string)$total,
            "avg_{$suffix}" => '15.0000000000000000',
            "min_{$suffix}" => 1,
            "pct5_{$suffix}" => 2.5,
            "q1_4_{$suffix}" => 10.0,
            "median_{$suffix}" => 15.0,
            "q3_4_{$suffix}" => 20.0,
            "pct95_{$suffix}" => 27.5,
            "max_{$suffix}" => 30,
            "stddev_{$suffix}" => 4.5,
        ];
    }
}
