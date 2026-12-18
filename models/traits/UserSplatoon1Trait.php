<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\Battle;
use app\models\User;
use app\models\Weapon;
use yii\db\ActiveQuery;

/**
 * Gives the Splatoon battles and weapons of the users
 *
 * @property-read Battle|null $latestBattle
 * @property-read Weapon|null $mainWeapon
 */
#[InjectTo([User::class])]
trait UserSplatoon1Trait
{
    /**
     * @return ActiveQuery<Weapon>
     */
    public function getMainWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon::class, ['id' => 'weapon_id'])
            ->viaTable('user_weapon', ['user_id' => 'id'], static function (ActiveQuery $query): void {
                $query->orderBy('{{user_weapon}}.[[count]] DESC')->limit(1);
            });
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getLatestBattle(): ActiveQuery
    {
        return $this->hasOne(Battle::class, ['user_id' => 'id'])
            ->orderBy('{{battle}}.[[id]] DESC')
            ->limit(1);
    }
}
