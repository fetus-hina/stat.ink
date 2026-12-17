<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\gii\data\traits;

use app\attributes\InjectTo;
use yii\db\ActiveQuery;

/**
 * Declares find(), which the find() that the generator writes for the query of CustomQueryTrait would hide
 */
#[InjectTo(['app\models\FindAndQuery'])]
trait FindAndQueryTrait
{
    public static function find(): ActiveQuery
    {
        return new ActiveQuery(self::class);
    }
}
