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
 * This is the model class for table "splatoon_version3".
 *
 * @property int $id
 * @property string $tag
 * @property int $group_id
 * @property string $name
 * @property string $release_at
 *
 * @property Battle3[] $battle3s
 * @property SplatoonVersionGroup3 $group
 */
final class SplatoonVersion3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'splatoon_version3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['tag', 'group_id', 'name', 'release_at'], 'required'],
            [['group_id'], 'default', 'value' => null],
            [['group_id'], 'integer'],
            [['release_at'], 'safe'],
            [['tag'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['group_id'], 'exist', 'skipOnError' => true, 'targetClass' => SplatoonVersionGroup3::class, 'targetAttribute' => ['group_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'tag' => 'Tag',
            'group_id' => 'Group ID',
            'name' => 'Name',
            'release_at' => 'Release At',
        ];
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    public function getBattle3s(): ActiveQuery
    {
        return $this->hasMany(Battle3::class, ['version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SplatoonVersionGroup3>
     */
    public function getGroup(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersionGroup3::class, ['id' => 'group_id']);
    }
}
