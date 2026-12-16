<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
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
 * This is the model class for table "splatoon_version".
 *
 * @property int $id
 * @property string $tag
 * @property string $name
 * @property string $released_at
 *
 * @property Battle[] $battles
 */
final class SplatoonVersion extends ActiveRecord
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
        return 'splatoon_version';
    }

    /**
     * @inheritdoc
     */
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
        ];
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['version_id' => 'id']);
    }
}
