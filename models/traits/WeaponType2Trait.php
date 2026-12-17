<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\Weapon2;
use app\models\WeaponType2;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for WeaponType2
 *
 * @property Weapon2[] $weapons
 */
#[InjectTo([WeaponType2::class])]
trait WeaponType2Trait
{
    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapons(): ActiveQuery
    {
        return $this->hasMany(Weapon2::class, ['type_id' => 'id']);
    }
}
