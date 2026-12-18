<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "splatoon_version_group3".
 *
 * @property int $id
 * @property string $tag
 * @property string $name
 *
 * @property SplatoonVersion3[] $splatoonVersion3s
 * @property StatWeapon3XUsagePerVersion[] $statWeapon3XUsagePerVersions
 */
final class SplatoonVersionGroup3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'splatoon_version_group3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['tag', 'name'], 'required'],
            [['tag'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'tag' => 'Tag',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<SplatoonVersion3>
     */
    public function getSplatoonVersion3s(): ActiveQuery
    {
        return $this->hasMany(SplatoonVersion3::class, ['group_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3XUsagePerVersion>
     */
    public function getStatWeapon3XUsagePerVersions(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3XUsagePerVersion::class, ['version_group_id' => 'id']);
    }
}
