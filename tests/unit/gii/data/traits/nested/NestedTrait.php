<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\gii\data\traits\nested;

use JsonSerializable;
use Stringable;
use app\attributes\Implement;
use app\attributes\InjectTo;

#[InjectTo(['app\models\Bar'])]
#[Implement([JsonSerializable::class, Stringable::class])]
trait NestedTrait
{
}
