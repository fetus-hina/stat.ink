<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\GearConfigurationSecondary2;

/**
 * Implements what gii does not generate for GearConfigurationSecondary2
 */
#[InjectTo([GearConfigurationSecondary2::class])]
trait GearConfigurationSecondary2Trait
{
}
