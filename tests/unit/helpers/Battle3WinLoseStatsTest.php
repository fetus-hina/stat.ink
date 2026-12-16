<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\helpers\Battle3WinLoseStats;

final class Battle3WinLoseStatsTest extends Unit
{
    private const array COUNTS = [
        'winKnockout' => 1,
        'winTime' => 2,
        'winUnknown' => 3,
        'loseKnockout' => 4,
        'loseTime' => 5,
        'loseUnknown' => 6,
    ];

    public function testFromCountsForRankedRule(): void
    {
        $this->assertEquals(
            new Battle3WinLoseStats(
                canKnockout: true,
                winKnockout: 1,
                winTime: 2,
                winUnknown: 3,
                loseKnockout: 4,
                loseTime: 5,
                loseUnknown: 6,
            ),
            Battle3WinLoseStats::fromCounts(self::COUNTS, 'gachi'),
        );
    }

    public function testFromCountsForTurfWarMovesEverythingToTime(): void
    {
        $this->assertEquals(
            new Battle3WinLoseStats(
                canKnockout: false,
                winKnockout: 0,
                winTime: 6,
                winUnknown: 0,
                loseKnockout: 0,
                loseTime: 15,
                loseUnknown: 0,
            ),
            Battle3WinLoseStats::fromCounts(self::COUNTS, 'nawabari'),
        );
    }

    /**
     * Same as the Win % page (WinRateAction): only turf war is forced to "time"
     */
    public function testFromCountsForTricolorKeepsCounts(): void
    {
        $this->assertEquals(
            new Battle3WinLoseStats(
                canKnockout: false,
                winKnockout: 1,
                winTime: 2,
                winUnknown: 3,
                loseKnockout: 4,
                loseTime: 5,
                loseUnknown: 6,
            ),
            Battle3WinLoseStats::fromCounts(self::COUNTS, 'tricolor'),
        );
    }

    public function testFromCountsForUnknownRuleKeepsCounts(): void
    {
        $this->assertEquals(
            new Battle3WinLoseStats(
                canKnockout: false,
                winKnockout: 1,
                winTime: 2,
                winUnknown: 3,
                loseKnockout: 4,
                loseTime: 5,
                loseUnknown: 6,
            ),
            Battle3WinLoseStats::fromCounts(self::COUNTS, null),
        );
    }

    public function testSum(): void
    {
        $turf = Battle3WinLoseStats::fromCounts(self::COUNTS, 'nawabari');
        $ranked = Battle3WinLoseStats::fromCounts(self::COUNTS, 'gachi');

        $this->assertEquals(
            new Battle3WinLoseStats(
                canKnockout: true,
                winKnockout: 1,
                winTime: 8,
                winUnknown: 3,
                loseKnockout: 4,
                loseTime: 20,
                loseUnknown: 6,
            ),
            Battle3WinLoseStats::sum([$turf, $ranked]),
        );

        $this->assertFalse(Battle3WinLoseStats::sum([$turf, $turf])->canKnockout);
    }

    public function testBattlesAndWinsComeFromTheBreakdown(): void
    {
        $stats = new Battle3WinLoseStats(
            canKnockout: true,
            winKnockout: 1,
            winTime: 2,
            winUnknown: 3,
            loseKnockout: 4,
            loseTime: 5,
            loseUnknown: 6,
        );

        $this->assertSame(21, $stats->battles);
        $this->assertSame(6, $stats->wins);
    }

    public function testSumOfEmptyList(): void
    {
        $this->assertEquals(
            new Battle3WinLoseStats(
                canKnockout: false,
                winKnockout: 0,
                winTime: 0,
                winUnknown: 0,
                loseKnockout: 0,
                loseTime: 0,
                loseUnknown: 0,
            ),
            Battle3WinLoseStats::sum([]),
        );
    }

    /**
     * @param array{int, int} $a
     * @param array{int, int} $b
     */
    #[DataProvider('provideCompareByWinRate')]
    public function testCompareByWinRate(int $expected, array $a, array $b): void
    {
        $this->assertSame(
            $expected,
            Battle3WinLoseStats::compareByWinRate(self::makeStats(...$a), self::makeStats(...$b)),
        );
    }

    /**
     * @return array<string, array{int, array{int, int}, array{int, int}}>
     */
    public static function provideCompareByWinRate(): array
    {
        return [
            'higher win rate first' => [-1, [2, 3], [1, 3]],
            'lower win rate last' => [1, [1, 3], [2, 3]],
            'win rate is compared, not wins' => [-1, [1, 1], [9, 10]],
            'same win rate, more battles first' => [-1, [2, 4], [1, 2]],
            'same win rate and battles' => [0, [1, 2], [1, 2]],
            'zero battles last' => [-1, [0, 1], [0, 0]],
        ];
    }

    private static function makeStats(int $wins, int $battles): Battle3WinLoseStats
    {
        return Battle3WinLoseStats::fromCounts(
            [
                'winKnockout' => 0,
                'winTime' => $wins,
                'winUnknown' => 0,
                'loseKnockout' => 0,
                'loseTime' => $battles - $wins,
                'loseUnknown' => 0,
            ],
            'gachi',
        );
    }
}
