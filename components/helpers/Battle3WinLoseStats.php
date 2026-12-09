<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use function array_any;
use function array_map;
use function array_sum;

/**
 * Win/lose counts of Splatoon 3 battles, broken down by knockout
 *
 * @phpstan-type WinLoseCounts array{
 *   winKnockout: int,
 *   winTime: int,
 *   winUnknown: int,
 *   loseKnockout: int,
 *   loseTime: int,
 *   loseUnknown: int
 * }
 */
final readonly class Battle3WinLoseStats
{
    /**
     * Counters: `[key => [isWin, isKnockout]]`
     */
    public const array COUNTERS = [
        'winKnockout' => [true, true],
        'winTime' => [true, false],
        'winUnknown' => [true, null],
        'loseKnockout' => [false, true],
        'loseTime' => [false, false],
        'loseUnknown' => [false, null],
    ];

    /**
     * @param bool $canKnockout Whether the battles can end in a knockout (ranked rules)
     */
    public function __construct(
        public bool $canKnockout,
        public int $battles,
        public int $wins,
        public int $winKnockout,
        public int $winTime,
        public int $winUnknown,
        public int $loseKnockout,
        public int $loseTime,
        public int $loseUnknown,
    ) {
    }

    /**
     * @param WinLoseCounts $counts
     * @param string|null $ruleGroupKey key of rule_group3, or null if the rule is unknown
     */
    public static function fromCounts(array $counts, ?string $ruleGroupKey): self
    {
        if ($ruleGroupKey === 'nawabari') {
            // Turf War battles always end in time.
            // Same as WinRateAction does. It matters when they are summed with ranked battles.
            $counts = [
                'winKnockout' => 0,
                'winTime' => $counts['winKnockout'] + $counts['winTime'] + $counts['winUnknown'],
                'winUnknown' => 0,
                'loseKnockout' => 0,
                'loseTime' => $counts['loseKnockout'] + $counts['loseTime'] + $counts['loseUnknown'],
                'loseUnknown' => 0,
            ];
        }

        $wins = $counts['winKnockout'] + $counts['winTime'] + $counts['winUnknown'];
        $loses = $counts['loseKnockout'] + $counts['loseTime'] + $counts['loseUnknown'];

        return new self(
            canKnockout: $ruleGroupKey === 'gachi',
            battles: $wins + $loses,
            wins: $wins,
            winKnockout: $counts['winKnockout'],
            winTime: $counts['winTime'],
            winUnknown: $counts['winUnknown'],
            loseKnockout: $counts['loseKnockout'],
            loseTime: $counts['loseTime'],
            loseUnknown: $counts['loseUnknown'],
        );
    }

    /**
     * @param list<self> $list
     */
    public static function sum(array $list): self
    {
        return new self(
            canKnockout: array_any($list, static fn (self $stats): bool => $stats->canKnockout),
            battles: self::sumOf($list, static fn (self $stats): int => $stats->battles),
            wins: self::sumOf($list, static fn (self $stats): int => $stats->wins),
            winKnockout: self::sumOf($list, static fn (self $stats): int => $stats->winKnockout),
            winTime: self::sumOf($list, static fn (self $stats): int => $stats->winTime),
            winUnknown: self::sumOf($list, static fn (self $stats): int => $stats->winUnknown),
            loseKnockout: self::sumOf($list, static fn (self $stats): int => $stats->loseKnockout),
            loseTime: self::sumOf($list, static fn (self $stats): int => $stats->loseTime),
            loseUnknown: self::sumOf($list, static fn (self $stats): int => $stats->loseUnknown),
        );
    }

    /**
     * @param list<self> $list
     * @param callable(self): int $value
     */
    private static function sumOf(array $list, callable $value): int
    {
        return array_sum(array_map($value, $list));
    }

    /**
     * Comparator: higher winning percentage first, then more battles first
     *
     */
    public static function compareByWinRate(self $a, self $b): int
    {
        // Compare wins/battles without division (battles may be zero)
        return $b->wins * $a->battles <=> $a->wins * $b->battles
            ?: $b->battles <=> $a->battles;
    }
}
