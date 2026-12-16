<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\behaviors\CompressBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "battle_events2".
 *
 * @property int $id
 * @property string $events
 *
 * @property Battle2 $battle2
 */
final class BattleEvents2 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'battle_events2';
    }

    #[Override]
    public function behaviors(): array
    {
        return [
            [
                'class' => CompressBehavior::class,
                'attribute' => 'events',
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'events'], 'required'],
            [['id'], 'integer'],
            [['events'], 'string'],
            [['id'], 'exist', 'skipOnError' => true,
                'targetClass' => Battle2::class,
                'targetAttribute' => ['id' => 'id'],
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
            'events' => 'Events',
        ];
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2(): ActiveQuery
    {
        return $this->hasOne(Battle2::class, ['id' => 'id']);
    }
}
