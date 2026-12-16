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
 * This is the model class for table "x_matching_group_version3".
 *
 * @property int $id
 * @property string $minimum_version
 * @property int $minimum_season_id
 *
 * @property Season3 $minimumSeason
 * @property Weapon3[] $weapons
 * @property XMatchingGroupWeapon3[] $xMatchingGroupWeapon3s
 */
final class XMatchingGroupVersion3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'x_matching_group_version3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['minimum_version', 'minimum_season_id'], 'required'],
            [['minimum_season_id'], 'default', 'value' => null],
            [['minimum_season_id'], 'integer'],
            [['minimum_version'], 'string', 'max' => 16],
            [['minimum_version'], 'unique'],
            [['minimum_season_id'], 'exist', 'skipOnError' => true, 'targetClass' => Season3::class, 'targetAttribute' => ['minimum_season_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'minimum_version' => 'Minimum Version',
            'minimum_season_id' => 'Minimum Season ID',
        ];
    }

    /**
     * @return ActiveQuery<Season3>
     */
    public function getMinimumSeason(): ActiveQuery
    {
        return $this->hasOne(Season3::class, ['id' => 'minimum_season_id']);
    }

    /**
     * @return ActiveQuery<Weapon3>
     */
    public function getWeapons(): ActiveQuery
    {
        return $this->hasMany(Weapon3::class, ['id' => 'weapon_id'])->viaTable('x_matching_group_weapon3', ['version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<XMatchingGroupWeapon3>
     */
    public function getXMatchingGroupWeapon3s(): ActiveQuery
    {
        return $this->hasMany(XMatchingGroupWeapon3::class, ['version_id' => 'id']);
    }
}
