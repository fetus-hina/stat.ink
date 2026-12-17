<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\SupportLevel;

/**
 * Implements what gii does not generate for SupportLevel
 */
#[InjectTo([SupportLevel::class])]
trait SupportLevelTrait
{
    public const int FULL = 1;

    public const int ALMOST = 2;

    public const int PARTIAL = 3;

    public const int FEW = 4;

    public const int MACHINE = 5;
}
