<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\BattleEvents2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "battle_events2".
 *
 * @property int $id
 * @property string $events
 *
 * @property Battle2 $id0
 */
final class BattleEvents2 extends ActiveRecord
{
    use BattleEvents2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'battle_events2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'events'], 'required'],
            [['id'], 'default', 'value' => null],
            [['id'], 'integer'],
            [['events'], 'string'],
            [['id'], 'unique'],
            [['id'], 'exist', 'skipOnError' => true, 'targetClass' => Battle2::class, 'targetAttribute' => ['id' => 'id']],
        ];
    }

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
    public function getId0(): ActiveQuery
    {
        return $this->hasOne(Battle2::class, ['id' => 'id']);
    }
}
