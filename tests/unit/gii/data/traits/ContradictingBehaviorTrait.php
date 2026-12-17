<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\gii\data\traits;

use app\attributes\Behavior;
use app\attributes\InjectTo;
use yii\behaviors\TimestampBehavior;

#[InjectTo(['app\models\Contradiction'])]
#[Behavior(TimestampBehavior::class, fills: ['created_at'])]
trait ContradictingBehaviorTrait
{
}
