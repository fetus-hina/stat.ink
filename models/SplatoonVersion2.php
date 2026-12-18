<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\SplatoonVersion2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "splatoon_version2".
 *
 * @property int $id
 * @property string $tag
 * @property string $name
 * @property-read string $released_at
 * @property-write string|ExpressionInterface $released_at
 * @property int $group_id
 *
 * @property Battle2[] $battle2s
 * @property Battle2[] $battle2s0
 * @property SplatoonVersionGroup2 $group
 * @property StatWeapon2KdWinRate[] $statWeapon2KdWinRates
 * @property StatWeapon2Result[] $statWeapon2Results
 * @property WeaponAttack2[] $weaponAttack2s
 * @property Weapon2[] $weapons
 */
final class SplatoonVersion2 extends ActiveRecord
{
    use SplatoonVersion2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'splatoon_version2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['tag', 'name', 'released_at', 'group_id'], 'required'],
            [['released_at'], 'safe'],
            [['group_id'], 'default', 'value' => null],
            [['group_id'], 'integer'],
            [['tag'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['tag'], 'unique'],
            [['group_id'], 'exist', 'skipOnError' => true, 'targetClass' => SplatoonVersionGroup2::class, 'targetAttribute' => ['group_id' => 'id']],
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
            'group_id' => 'Group ID',
        ];
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s0(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['agent_game_version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SplatoonVersionGroup2>
     */
    public function getGroup(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersionGroup2::class, ['id' => 'group_id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2KdWinRate>
     */
    public function getStatWeapon2KdWinRates(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2KdWinRate::class, ['version_group_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2Result>
     */
    public function getStatWeapon2Results(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2Result::class, ['version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<WeaponAttack2>
     */
    public function getWeaponAttack2s(): ActiveQuery
    {
        return $this->hasMany(WeaponAttack2::class, ['version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapons(): ActiveQuery
    {
        return $this->hasMany(Weapon2::class, ['id' => 'weapon_id'])->viaTable('weapon_attack2', ['version_id' => 'id']);
    }
}
