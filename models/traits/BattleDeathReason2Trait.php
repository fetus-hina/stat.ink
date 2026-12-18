<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\BattleDeathReason2;

/**
 * Implements what gii does not generate for BattleDeathReason2
 */
#[InjectTo([BattleDeathReason2::class])]
trait BattleDeathReason2Trait
{
}
