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
 * This is the model class for table "x_matching_group3".
 *
 * @property int $id
 * @property string $name
 * @property string $short_name
 * @property string $color
 * @property int $rank
 *
 * @property XMatchingGroupWeapon3[] $xMatchingGroupWeapon3s
 */
final class XMatchingGroup3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'x_matching_group3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['name', 'short_name', 'color', 'rank'], 'required'],
            [['rank'], 'default', 'value' => null],
            [['rank'], 'integer'],
            [['name'], 'string', 'max' => 32],
            [['short_name'], 'string', 'max' => 8],
            [['color'], 'string', 'max' => 6],
            [['name'], 'unique'],
            [['rank'], 'unique'],
            [['short_name'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
            'short_name' => 'Short Name',
            'color' => 'Color',
            'rank' => 'Rank',
        ];
    }

    /**
     * @return ActiveQuery<XMatchingGroupWeapon3>
     */
    public function getXMatchingGroupWeapon3s(): ActiveQuery
    {
        return $this->hasMany(XMatchingGroupWeapon3::class, ['group_id' => 'id']);
    }
}
