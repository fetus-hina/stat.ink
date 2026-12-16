<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\gii\data\traits;

use Stringable;
use app\attributes\Implement;
use app\attributes\InjectTo;
use yii\web\IdentityInterface;

#[InjectTo(['app\models\Foo', 'app\models\Bar'])]
#[Implement([Stringable::class, IdentityInterface::class])]
trait IdentityTrait
{
}
