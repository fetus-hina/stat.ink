<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\helpers\Translator;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "rank2".
 *
 * @property int $id
 * @property int $group_id
 * @property int $rank
 * @property string $key
 * @property string $name
 * @property int $int_base
 *
 * @property Battle2[] $battles
 * @property RankGroup2 $group
 */
final class Rank2 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'rank2';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['group_id', 'rank', 'key', 'name', 'int_base'], 'required'],
            [['group_id', 'rank', 'int_base'], 'integer'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['name'], 'unique'],
            [['rank'], 'unique'],
            [['group_id'], 'exist', 'skipOnError' => true,
                'targetClass' => RankGroup2::class,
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
            'group_id' => 'Group ID',
            'rank' => 'Rank',
            'key' => 'Key',
            'name' => 'Name',
            'int_base' => 'Int Base',
        ];
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['rank_id' => 'id']);
    }

    /**
     * @return ActiveQuery<RankGroup2>
     */
    public function getGroup(): ActiveQuery
    {
        return $this->hasOne(RankGroup2::class, ['id' => 'group_id']);
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'zone' => $this->group->toJsonArray(),
            'name' => Translator::translateToAll('app-rank2', $this->name),
        ];
    }

    /**
     * @return array{string, int|null}|null
     */
    public static function parseRankNumber(int $rankNumber): ?array
    {
        $numberInRank = $rankNumber % 100;
        $rankNumber = $rankNumber - $numberInRank;
        $model = self::findOne(['int_base' => $rankNumber]);
        if ($model === null) {
            return null;
        }

        if ($model->key !== 's+') {
            return [$model->name, null];
        }

        return [$model->name, $numberInRank];
    }
}
