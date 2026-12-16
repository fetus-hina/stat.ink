<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\BattleEventsTrait;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "battle_events".
 *
 * @property int $id
 * @property string $events
 */
final class BattleEvents extends ActiveRecord
{
    use BattleEventsTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'battle_events';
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
}
