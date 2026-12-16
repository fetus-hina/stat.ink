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
 * This is the model class for table "salmon_event3_alias".
 *
 * @property int $id
 * @property string $key
 * @property int $event_id
 *
 * @property SalmonEvent3 $event
 */
final class SalmonEvent3Alias extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_event3_alias';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'event_id'], 'required'],
            [['event_id'], 'default', 'value' => null],
            [['event_id'], 'integer'],
            [['key'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['event_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonEvent3::class, 'targetAttribute' => ['event_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'event_id' => 'Event ID',
        ];
    }

    /**
     * @return ActiveQuery<SalmonEvent3>
     */
    public function getEvent(): ActiveQuery
    {
        return $this->hasOne(SalmonEvent3::class, ['id' => 'event_id']);
    }
}
