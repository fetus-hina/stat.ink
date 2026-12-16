<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\StatSalmon2ClearRate;
use app\models\StatSalmon2WeaponClearRate;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for StatSalmon2ClearRate
 */
#[InjectTo([StatSalmon2ClearRate::class])]
trait StatSalmon2ClearRateTrait
{
    /**
     * @return ActiveQuery<StatSalmon2WeaponClearRate>
     */
    public function getWeaponStats(): ActiveQuery
    {
        return $this->hasMany(StatSalmon2WeaponClearRate::class, ['stage_id' => 'stage_id']);
    }
}
