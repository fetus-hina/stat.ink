<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\CustomQuery;
use app\attributes\InjectTo;
use app\models\StatWeapon2KdWinRate;
use app\models\query\StatWeapon2KdWinRateQuery;

#[InjectTo([StatWeapon2KdWinRate::class])]
#[CustomQuery(StatWeapon2KdWinRateQuery::class)]
trait StatWeapon2KdWinRateTrait
{
}
