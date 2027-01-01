<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use InvalidArgumentException;

use function abs;
use function array_keys;
use function floor;
use function max;
use function min;
use function pow;
use function round;
use function sprintf;
use function sqrt;

/**
 * Helpers for histograms of discrete values (values on a fixed grid, e.g. 0.025 steps).
 *
 * Values are handled as integer multiples of the grid unit internally to avoid
 * floating point errors (e.g. 0.725 / 0.025 = 28.999...).
 */
final class DiscreteHistogram
{
    private const int PRECISION = 6;

    /**
     * @param array<array{float, int}> $rows list of [value, count]
     * @return array{n: int, mean: float, stddev: float|null}|null
     */
    public static function summarize(array $rows): ?array
    {
        $n = 0;
        $sum = 0.0;
        foreach ($rows as [$value, $count]) {
            $n += $count;
            $sum += $value * $count;
        }

        if ($n < 1) {
            return null;
        }

        $mean = $sum / $n;
        if ($n < 2) {
            return ['n' => $n, 'mean' => $mean, 'stddev' => null];
        }

        $sqDev = 0.0;
        foreach ($rows as [$value, $count]) {
            $sqDev += ($value - $mean) ** 2 * $count;
        }

        return [
            'n' => $n,
            'mean' => $mean,
            'stddev' => sqrt($sqDev / ($n - 1)),
        ];
    }

    /**
     * Bin width by Scott's rule (3.5σ / n^(1/3)), rounded to a multiple of the grid unit.
     *
     * Returns the unit itself when the width cannot be determined.
     */
    public static function scottWidth(int $n, ?float $stddev, float $unit): float
    {
        if ($n < 2 || $stddev === null || $stddev <= 0.0) {
            return $unit;
        }

        $width = 3.5 * $stddev / pow($n, 1.0 / 3.0);
        $units = max(1, (int)round($width / $unit));

        return round($units * $unit, self::PRECISION);
    }

    /**
     * Lower bound of the bin that the value belongs to.
     *
     * @param float|null $overflow values greater than or equal to this are merged into the bin starting at this value
     */
    public static function binStart(float $value, float $width, float $unit, ?float $overflow = null): float
    {
        $widthUnits = self::toUnits($width, $unit);
        if ($widthUnits < 1 || abs($widthUnits * $unit - $width) > 1e-9) {
            throw new InvalidArgumentException('The width must be a positive multiple of the unit');
        }

        $valueUnits = self::toUnits($value, $unit);
        if ($overflow !== null && $valueUnits >= self::toUnits($overflow, $unit)) {
            return round($overflow, self::PRECISION);
        }

        $startUnits = (int)floor($valueUnits / $widthUnits) * $widthUnits;

        return round($startUnits * $unit, self::PRECISION);
    }

    /**
     * Adds the counts of the values into their bins, keyed by binKey() of the bin start
     *
     * @param array<array-key, int> $values value => count
     * @return array<string, int> bin start => count
     */
    public static function countBins(array $values, float $width, float $unit): array
    {
        $bins = [];
        foreach ($values as $value => $count) {
            $key = self::binKey(self::binStart((float)$value, $width, $unit));
            $bins[$key] = ($bins[$key] ?? 0) + $count;
        }

        return $bins;
    }

    /**
     * Returns the first and the last bin start of all the series, or null if no series has a bin
     *
     * @param array<array<string, int>> $binSets bins of each series, as countBins() gives them
     * @return array{float, float}|null
     */
    public static function binRange(array $binSets): ?array
    {
        $range = null;
        foreach ($binSets as $bins) {
            foreach (array_keys($bins) as $key) {
                $start = (float)$key;
                $range = $range === null ? [$start, $start] : [min($range[0], $start), max($range[1], $start)];
            }
        }

        return $range;
    }

    /**
     * Returns the points of a frequency polygon: the share (%) of each bin of the range at its middle
     *
     * The empty bins are 0, so that the polygon is drawn continuously.
     *
     * @param array<string, int> $bins bin start => count, as countBins() gives them
     * @param int $n the number of samples
     * @param array{float, float} $range the first and the last bin start
     * @return list<array{x: float, y: float}>
     */
    public static function polygon(array $bins, int $n, array $range, float $width): array
    {
        [$first, $last] = $range;
        $steps = (int)round(($last - $first) / $width);
        $points = [];
        for ($i = 0; $i <= $steps; ++$i) {
            $start = round($first + $i * $width, self::PRECISION);
            $points[] = [
                'x' => round($start + $width / 2, self::PRECISION),
                'y' => 100.0 * ($bins[self::binKey($start)] ?? 0) / $n,
            ];
        }

        return $points;
    }

    private static function binKey(float $start): string
    {
        return sprintf('%.' . self::PRECISION . 'f', $start);
    }

    private static function toUnits(float $value, float $unit): int
    {
        return (int)round($value / $unit);
    }
}
