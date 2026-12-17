<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\gii\data\traits;

use app\attributes\CustomQuery;
use app\attributes\InjectTo;
use yii\db\ActiveQuery;

#[InjectTo(['app\models\TwoQueries'])]
#[CustomQuery(ActiveQuery::class)]
trait OtherQueryTrait
{
}
