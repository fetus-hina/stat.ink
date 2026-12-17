<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\SplatoonVersionGroup2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "splatoon_version_group2".
 *
 * @property int $id
 * @property string|null $tag
 * @property string|null $name
 *
 * @property SplatoonVersion2[] $splatoonVersion2s
 * @property StatWeapon2Tier[] $statWeapon2Tiers
 */
final class SplatoonVersionGroup2 extends ActiveRecord
{
    use SplatoonVersionGroup2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'splatoon_version_group2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['tag', 'name'], 'default', 'value' => null],
            [['tag'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['name'], 'unique'],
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
        ];
    }

    /**
     * @return ActiveQuery<SplatoonVersion2>
     */
    public function getSplatoonVersion2s(): ActiveQuery
    {
        return $this->hasMany(SplatoonVersion2::class, ['group_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2Tier>
     */
    public function getStatWeapon2Tiers(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2Tier::class, ['version_group_id' => 'id']);
    }
}
