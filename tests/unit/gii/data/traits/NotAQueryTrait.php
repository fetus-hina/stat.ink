<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\gii\data\traits;

use app\attributes\CustomQuery;
use app\attributes\InjectTo;
use stdClass;

#[InjectTo(['app\models\NotAQuery'])]
#[CustomQuery(stdClass::class)]
trait NotAQueryTrait
{
}
