<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\stage\map;

use app\models\Rule;
use app\models\StatWeaponMapTrend;

/**
 * The recent rotation history and the weapon trends of a stage for a rule
 */
final readonly class RuleData
{
    /**
     * @param list<History> $history The latest periods first
     * @param list<StatWeaponMapTrend> $trends The most used weapons first
     */
    public function __construct(
        public Rule $rule,
        public array $history,
        public array $trends,
        public int $trendTotalBattles,
    ) {
    }
}
