<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\Ability2;
use app\models\Brand2;
use app\models\Gear2;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for Ability2
 *
 * @property Brand2[] $strengthBrands
 * @property Brand2[] $weaknessBrands
 * @property Gear2[] $gears
 */
#[InjectTo([Ability2::class])]
trait Ability2Trait
{
    /**
     * @return ActiveQuery<Brand2>
     */
    public function getStrengthBrands(): ActiveQuery
    {
        return $this->hasMany(Brand2::class, ['strength_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Brand2>
     */
    public function getWeaknessBrands(): ActiveQuery
    {
        return $this->hasMany(Brand2::class, ['weakness_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Gear2>
     */
    public function getGears(): ActiveQuery
    {
        return $this->hasMany(Gear2::class, ['ability_id' => 'id']);
    }
}
