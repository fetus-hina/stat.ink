<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\BattleImageType;

/**
 * Implements what gii does not generate for BattleImageType
 */
#[InjectTo([BattleImageType::class])]
trait BattleImageTypeTrait
{
    public const int ID_JUDGE = 1;

    public const int ID_RESULT = 2;

    public const int ID_GEAR = 3;
}
