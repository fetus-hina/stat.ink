<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats\monthlyReport;

use app\components\helpers\Battle3WinLoseStats;
use app\models\Lobby3;
use app\models\Map3;
use app\models\Rule3;

/**
 * The battles of a month in a lobby, a rule and a stage, as the query returns them
 */
final readonly class Row
{
    /**
     * @param Rule3|null $rule null when the battles have no rule
     * @param Map3|null $map null when the battles have no stage
     */
    public function __construct(
        public Lobby3 $lobby,
        public ?Rule3 $rule,
        public ?Map3 $map,
        public Battle3WinLoseStats $stats,
    ) {
    }
}
