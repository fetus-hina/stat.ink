<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use DateTimeInterface;
use Override;
use app\components\helpers\DateTimeHelper;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "splatoon_version2".
 *
 * @property int $id
 * @property string $tag
 * @property string $name
 * @property string $released_at
 * @property int $group_id
 *
 * @property Battle2[] $battles
 * @property SplatoonVersionGroup2 $group
 * @property StatWeapon2Result[] $statWeapon2Results
 */
final class SplatoonVersion2 extends ActiveRecord
{
    public static function findCurrentVersion(?DateTimeInterface $at = null): ?self
    {
        return static::find()
            ->andWhere(['<=', 'released_at', ($at ?? DateTimeHelper::now())->format(DateTimeInterface::ATOM)])
            ->orderBy('[[released_at]] DESC')
            ->limit(1)
            ->one();
    }

    #[Override]
    public static function tableName(): string
    {
        return 'splatoon_version2';
    }

    /**
     * @inheritdoc
     */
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
            [['group_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SplatoonVersionGroup2::class,
                'targetAttribute' => ['group_id' => 'id'],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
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
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SplatoonVersionGroup2>
     */
    public function getGroup(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersionGroup2::class, ['id' => 'group_id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2Result>
     */
    public function getStatWeapon2Results(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2Result::class, ['version_id' => 'id']);
    }
}
