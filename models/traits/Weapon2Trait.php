<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\SplatoonVersion2;
use app\models\Weapon2;
use app\models\WeaponAttack2;
use yii\db\ActiveQuery;
use yii\helpers\ArrayHelper;

use function array_filter;
use function array_shift;
use function version_compare;

/**
 * Implements what gii does not generate for Weapon2
 *
 * @property Weapon2 $mainReference
 * @property WeaponAttack2[] $weaponAttacks
 */
#[InjectTo([Weapon2::class])]
trait Weapon2Trait
{
    /**
     * @return ActiveQuery<self>
     */
    public function getMainReference(): ActiveQuery
    {
        return $this->hasOne(self::class, ['id' => 'main_group_id']);
    }

    /**
     * @return ActiveQuery<WeaponAttack2>
     */
    public function getWeaponAttacks(): ActiveQuery
    {
        return $this->hasMany(WeaponAttack2::class, ['weapon_id' => 'id']);
    }

    public function getWeaponAttack(SplatoonVersion2 $version): ?WeaponAttack2
    {
        $attacks = ArrayHelper::sort(
            array_filter(
                WeaponAttack2::find()
                    ->with(['version'])
                    ->andWhere(['weapon_id' => $this->id])
                    ->all(),
                static fn (WeaponAttack2 $model): bool => version_compare(
                    $model->version->tag,
                    $version->tag,
                    '<=',
                ),
            ),
            static fn (WeaponAttack2 $a, WeaponAttack2 $b): int => version_compare(
                $b->version->tag,
                $a->version->tag,
            ),
        );

        return $attacks !== [] ? array_shift($attacks) : null;
    }
}
