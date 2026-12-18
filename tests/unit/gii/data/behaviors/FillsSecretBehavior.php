<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\gii\data\behaviors;

use yii\base\Behavior;

/**
 * A behavior that is not an AttributeBehavior, whose columns the generator cannot read
 */
final class FillsSecretBehavior extends Behavior
{
}
