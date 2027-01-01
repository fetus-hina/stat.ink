<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\userDetailedStatsCell;

use TypeError;
use app\components\helpers\TypeHelper;

/**
 * The battles of a user on a stage in a mode, shown by UserDetailedStatsCell
 */
final readonly class CellData
{
    /**
     * @param int $win_ko The wins by knockout
     * @param int $win_to The wins by time out
     * @param int $battles_kd The battles that have both the kills and the deaths
     * @param int $kill_sum The kills of all the battles, including those without the deaths
     * @param int $death_sum The deaths of all the battles, including those without the kills
     * @param int $kill_sum_kd The kills of the battles counted in $battles_kd
     * @param int $death_sum_kd The deaths of the battles counted in $battles_kd
     * @param int $battles_pt The battles that have the turf inked
     * @param int $point_sum The turf inked, without the win bonus
     * @param int $battles_time The battles that have the kills, the deaths and a duration under 10 minutes
     * @param float $time_sum The total duration of the battles counted in $battles_time, in seconds
     * @param int $kill_sum_time The kills of the battles counted in $battles_time
     * @param int $death_sum_time The deaths of the battles counted in $battles_time
     */
    public function __construct(
        public int $win,
        public int $lose,
        public int $win_ko,
        public int $lose_ko,
        public int $win_to,
        public int $lose_to,
        public int $battles_kd,
        public int $kill_sum,
        public int $death_sum,
        public int $kill_sum_kd,
        public int $death_sum_kd,
        public int $battles_pt,
        public int $point_sum,
        public int $point_max,
        public int $battles_time,
        public float $time_sum,
        public int $kill_sum_time,
        public int $death_sum_time,
    ) {
    }

    public static function empty(): self
    {
        return new self(0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0.0, 0, 0);
    }

    /**
     * @param array<mixed> $row
     * @throws TypeError
     */
    public static function fromRow(array $row): self
    {
        return new self(
            win: TypeHelper::int($row['win']),
            lose: TypeHelper::int($row['lose']),
            win_ko: TypeHelper::int($row['win_ko']),
            lose_ko: TypeHelper::int($row['lose_ko']),
            win_to: TypeHelper::int($row['win_to']),
            lose_to: TypeHelper::int($row['lose_to']),
            battles_kd: TypeHelper::int($row['battles_kd']),
            kill_sum: TypeHelper::int($row['kill_sum']),
            death_sum: TypeHelper::int($row['death_sum']),
            kill_sum_kd: TypeHelper::int($row['kill_sum_kd']),
            death_sum_kd: TypeHelper::int($row['death_sum_kd']),
            battles_pt: TypeHelper::int($row['battles_pt']),
            point_sum: TypeHelper::int($row['point_sum']),
            point_max: TypeHelper::int($row['point_max']),
            battles_time: TypeHelper::int($row['battles_time']),
            time_sum: TypeHelper::float($row['time_sum']),
            kill_sum_time: TypeHelper::int($row['kill_sum_time']),
            death_sum_time: TypeHelper::int($row['death_sum_time']),
        );
    }
}
