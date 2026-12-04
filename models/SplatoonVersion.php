<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use DateTime;
use Override;
use app\components\helpers\DateTimeHelper;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use function gmdate;
use function is_int;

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
    public static function findCurrentVersion(DateTime|int|string|null $at = null): ?self
    {
        if ($at === null) {
            $at = DateTimeHelper::requestTime();
        }
        if (is_int($at)) {
            $at = gmdate('Y-m-d\TH:i:sP', $at);
        } elseif ($at instanceof DateTime) {
            $at = $at->format('Y-m-d\TH:i:sP');
        }
        return static::find()
            ->andWhere(['<=', 'released_at', $at])
            ->orderBy('[[released_at]] DESC')
            ->limit(1)
            ->one();
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public static function tableName()
    {
        return 'splatoon_version';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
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
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'tag' => 'Tag',
            'name' => 'Name',
            'released_at' => 'Released At',
        ];
    }

    /**
     * @return ActiveQuery
     */
    public function getBattles()
    {
        return $this->hasMany(Battle::class, ['version_id' => 'id']);
    }
}
