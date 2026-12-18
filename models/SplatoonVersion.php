<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\SplatoonVersionTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "splatoon_version".
 *
 * @property int $id
 * @property string $tag
 * @property string $name
 * @property-read string $released_at
 * @property-write string|ExpressionInterface $released_at
 *
 * @property Battle[] $battles
 * @property Battle[] $battles0
 * @property Weapon[] $mainWeapons
 * @property StatWeaponVsWeapon[] $statWeaponVsWeapons
 * @property WeaponAttack[] $weaponAttacks
 */
final class SplatoonVersion extends ActiveRecord
{
    use SplatoonVersionTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'splatoon_version';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['tag', 'name', 'released_at'], 'required'],
            [['released_at'], 'safe'],
            [['tag', 'name'], 'string', 'max' => 32],
            [['tag'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'tag' => 'Tag',
            'name' => 'Name',
            'released_at' => 'Released At',
        ];
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles0(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['agent_game_version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Weapon>
     */
    public function getMainWeapons(): ActiveQuery
    {
        return $this->hasMany(Weapon::class, ['id' => 'main_weapon_id'])->viaTable('weapon_attack', ['version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeaponVsWeapon>
     */
    public function getStatWeaponVsWeapons(): ActiveQuery
    {
        return $this->hasMany(StatWeaponVsWeapon::class, ['version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<WeaponAttack>
     */
    public function getWeaponAttacks(): ActiveQuery
    {
        return $this->hasMany(WeaponAttack::class, ['version_id' => 'id']);
    }
}
