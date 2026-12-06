<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\stage\map;

use app\components\helpers\Battle as BattleHelper;

use function array_slice;
use function rsort;

/**
 * A period in which a stage was in rotation for a rule
 */
final readonly class History
{
    /**
     * @param int|null $interval Seconds since the previous period ended, or null for the first period
     */
    public function __construct(
        public int $start,
        public int $end,
        public ?int $interval,
    ) {
    }

    /**
     * Builds the latest periods, newest first
     *
     * Pass one period more than $count to give the interval of the oldest one returned.
     * Without $count, every period is returned.
     *
     * @param int[] $periods
     * @param positive-int|null $count
     * @return list<self>
     */
    public static function latest(array $periods, ?int $count = null): array
    {
        rsort($periods);

        $list = [];
        foreach (array_slice($periods, 0, $count) as $i => $period) {
            [$start, $end] = BattleHelper::periodToRange($period);
            $prev = $periods[$i + 1] ?? null;
            $list[] = new self(
                $start,
                $end,
                $prev === null ? null : $start - BattleHelper::periodToRange($prev)[1],
            );
        }

        return $list;
    }
}
