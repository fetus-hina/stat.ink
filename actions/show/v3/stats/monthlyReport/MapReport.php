<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats\monthlyReport;

use app\components\helpers\Battle3WinLoseStats;
use app\models\Map3;

/**
 * The battles of a month in a lobby, a rule and a stage
 */
final readonly class MapReport
{
    public function __construct(
        public Map3 $map,
        public Battle3WinLoseStats $stats,
    ) {
    }
}
