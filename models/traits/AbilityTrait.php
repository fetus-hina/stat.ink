<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\Ability;
use app\models\Brand;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for Ability
 *
 * @property Brand[] $strengthBrands
 * @property Brand[] $weaknessBrands
 */
#[InjectTo([Ability::class])]
trait AbilityTrait
{
    /**
     * @return ActiveQuery<Brand>
     */
    public function getStrengthBrands(): ActiveQuery
    {
        return $this->hasMany(Brand::class, ['strength_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Brand>
     */
    public function getWeaknessBrands(): ActiveQuery
    {
        return $this->hasMany(Brand::class, ['weakness_id' => 'id']);
    }
}
