<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\WeaponCategory2;
use app\models\WeaponType2;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for WeaponCategory2
 *
 * @property WeaponType2[] $weaponTypes
 */
#[InjectTo([WeaponCategory2::class])]
trait WeaponCategory2Trait
{
    /**
     * @return ActiveQuery<WeaponType2>
     */
    public function getWeaponTypes(): ActiveQuery
    {
        return $this->hasMany(WeaponType2::class, ['category_id' => 'id']);
    }
}
