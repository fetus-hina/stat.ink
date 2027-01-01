<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats\dailyReport;

use app\models\Lobby3;
use app\models\Map3;
use app\models\Rule3;
use app\models\Weapon3;

/**
 * The battles of a day in a lobby, rule, stage and weapon
 */
final readonly class Row
{
    public function __construct(
        public Lobby3 $lobby,
        public Rule3 $rule,
        public Map3 $map,
        public Weapon3 $weapon,
        public Summary $summary,
    ) {
    }
}
