<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\Behavior;
use app\attributes\InjectTo;
use app\components\behaviors\TimestampBehavior;
use app\models\OstatusRsa;

/**
 * Implements what gii does not generate for OstatusRsa
 */
#[InjectTo([OstatusRsa::class])]
#[Behavior(TimestampBehavior::class)]
trait OstatusRsaTrait
{
}
