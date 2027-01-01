<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats\monthlyReport;

use app\components\helpers\Battle3WinLoseStats;
use app\models\Rule3;

/**
 * The battles of a month in a lobby and a rule, in total and by stage
 */
final readonly class RuleReport
{
    /**
     * @param Battle3WinLoseStats $stats Includes the battles without the stage, as the battle list does
     * @param list<MapReport> $maps
     */
    public function __construct(
        public Rule3 $rule,
        public Battle3WinLoseStats $stats,
        public array $maps,
    ) {
    }
}
