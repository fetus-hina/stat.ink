<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\Subweapon2;
use app\models\Weapon2;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for Subweapon2
 *
 * @property Weapon[] $weapons
 */
#[InjectTo([Subweapon2::class])]
trait Subweapon2Trait
{
    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapons(): ActiveQuery
    {
        return $this->hasMany(Weapon2::class, ['subweapon_id' => 'id']);
    }
}
