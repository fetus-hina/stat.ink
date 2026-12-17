<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\InjectTo;
use app\models\SafeFindOneTrait;
use app\models\Weapon;
use app\models\query\WeaponQuery;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for Weapon
 *
 * @property Weapon $mainReference
 */
#[InjectTo([Weapon::class])]
trait WeaponTrait
{
    use SafeFindOneTrait;

    #[Override]
    public static function find(): WeaponQuery
    {
        return new WeaponQuery(static::class);
    }

    /**
     * @return ActiveQuery<static>
     */
    public function getMainReference(): ActiveQuery
    {
        return $this->hasOne(static::class, ['id' => 'main_group_id']);
    }
}
