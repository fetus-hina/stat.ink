<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "x_matching_group_weapon3".
 *
 * @property int $version_id
 * @property int $weapon_id
 * @property int $group_id
 *
 * @property XMatchingGroup3 $group
 * @property XMatchingGroupVersion3 $version
 * @property Weapon3 $weapon
 */
final class XMatchingGroupWeapon3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'x_matching_group_weapon3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['version_id', 'weapon_id', 'group_id'], 'required'],
            [['version_id', 'weapon_id', 'group_id'], 'default', 'value' => null],
            [['version_id', 'weapon_id', 'group_id'], 'integer'],
            [['version_id', 'weapon_id'], 'unique', 'targetAttribute' => ['version_id', 'weapon_id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon3::class, 'targetAttribute' => ['weapon_id' => 'id']],
            [['group_id'], 'exist', 'skipOnError' => true, 'targetClass' => XMatchingGroup3::class, 'targetAttribute' => ['group_id' => 'id']],
            [['version_id'], 'exist', 'skipOnError' => true, 'targetClass' => XMatchingGroupVersion3::class, 'targetAttribute' => ['version_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'version_id' => 'Version ID',
            'weapon_id' => 'Weapon ID',
            'group_id' => 'Group ID',
        ];
    }

    /**
     * @return ActiveQuery<XMatchingGroup3>
     */
    public function getGroup(): ActiveQuery
    {
        return $this->hasOne(XMatchingGroup3::class, ['id' => 'group_id']);
    }

    /**
     * @return ActiveQuery<XMatchingGroupVersion3>
     */
    public function getVersion(): ActiveQuery
    {
        return $this->hasOne(XMatchingGroupVersion3::class, ['id' => 'version_id']);
    }

    /**
     * @return ActiveQuery<Weapon3>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon3::class, ['id' => 'weapon_id']);
    }
}
