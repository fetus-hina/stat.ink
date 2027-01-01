<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats\ruleTrend;

use app\components\helpers\TrendSeries;

use function array_column;
use function array_keys;
use function array_map;
use function array_merge;
use function array_slice;
use function count;

/**
 * The trend charts of a rule: the series of all battles and of the recent battles
 *
 * @phpstan-type TrendRow array{
 *   is_win: bool,
 *   kill: int|null,
 *   death: int|null,
 *   special: int|null,
 *   inked: int|null,
 *   rank: int|null,
 *   x_power: float|null
 * }
 * @phpstan-type TrendDataSeries array{
 *   battle: list<int>,
 *   winRate: list<float>,
 *   winRate20: list<float>,
 *   winRate50: list<float>,
 *   killRatio: list<float|null>,
 *   avgKill: list<float|null>,
 *   avgDeath: list<float|null>,
 *   avgSpecial: list<float|null>,
 *   inked: list<int|null>,
 *   avgInked: list<float|null>,
 *   rank: list<int|null>,
 *   xPower: list<float|null>
 * }
 */
final readonly class TrendData
{
    /**
     * @param int $battles The number of the battles
     * @param bool $thinned Whether the chart of all battles shows only some of them
     * @param TrendDataSeries $all The series of all battles, thinned out to at most the maximum points
     * @param TrendDataSeries|null $recent The series of the recent battles, null when there are not more of them
     */
    public function __construct(
        public int $battles,
        public bool $thinned,
        public array $all,
        public ?array $recent,
    ) {
    }

    /**
     * @param list<TrendRow> $rows The battles, oldest first
     * @param int<2, max> $maxPoints The maximum number of the points of the chart of all battles
     * @param int<1, max> $recentBattles The number of the battles of the chart of recent battles
     */
    public static function fromRows(array $rows, int $maxPoints, int $recentBattles): self
    {
        $wins = array_column($rows, 'is_win');

        /** @var TrendDataSeries $series */
        $series = array_merge(
            [
                'battle' => array_map(static fn (int $i): int => $i + 1, array_keys($rows)),
                'winRate20' => TrendSeries::movingRate($wins, 20),
                'winRate50' => TrendSeries::movingRate($wins, 50),
                'inked' => array_column($rows, 'inked'),
                // The rank and X power at the time; filled so that thinning out does not drop them
                'rank' => TrendSeries::carryForward(array_column($rows, 'rank')),
                'xPower' => TrendSeries::carryForward(array_column($rows, 'x_power')),
            ],
            self::makeCumulativeSeries($rows),
        );

        $battles = count($rows);
        $indices = TrendSeries::pickIndices($battles, $maxPoints);

        return new self(
            battles: $battles,
            thinned: count($indices) < $battles,
            all: self::mapSeries($series, static fn (array $values): array => TrendSeries::pick($values, $indices)),
            recent: $battles > $recentBattles
                ? array_merge(
                    self::mapSeries(
                        $series,
                        static fn (array $values): array => array_slice($values, -$recentBattles),
                    ),
                    // Cumulative values within the recent battles
                    self::makeCumulativeSeries(array_slice($rows, -$recentBattles)),
                )
                : null,
        );
    }

    /**
     * @param list<TrendRow> $rows
     * @return array{
     *   winRate: list<float>,
     *   killRatio: list<float|null>,
     *   avgKill: list<float|null>,
     *   avgDeath: list<float|null>,
     *   avgSpecial: list<float|null>,
     *   avgInked: list<float|null>
     * }
     */
    private static function makeCumulativeSeries(array $rows): array
    {
        $kills = array_column($rows, 'kill');
        $deaths = array_column($rows, 'death');

        // Kills and deaths are counted only when both of them are known
        $hasKD = array_map(
            static fn (array $row): bool => $row['kill'] !== null && $row['death'] !== null,
            $rows,
        );

        return [
            'winRate' => TrendSeries::cumulativeRate(array_column($rows, 'is_win')),
            'killRatio' => TrendSeries::cumulativeRatio($kills, $deaths),
            'avgKill' => TrendSeries::cumulativeAverage(
                array_map(static fn (?int $v, bool $ok): ?int => $ok ? $v : null, $kills, $hasKD),
            ),
            'avgDeath' => TrendSeries::cumulativeAverage(
                array_map(static fn (?int $v, bool $ok): ?int => $ok ? $v : null, $deaths, $hasKD),
            ),
            'avgSpecial' => TrendSeries::cumulativeAverage(array_column($rows, 'special')),
            'avgInked' => TrendSeries::cumulativeAverage(array_column($rows, 'inked')),
        ];
    }

    /**
     * @param TrendDataSeries $series
     * @param callable(list<int|float|null>): list<int|float|null> $callback
     * @return TrendDataSeries
     */
    private static function mapSeries(array $series, callable $callback): array
    {
        $ret = [];
        foreach ($series as $key => $values) {
            $ret[$key] = $callback($values);
        }

        /** @var TrendDataSeries */
        return $ret;
    }
}
