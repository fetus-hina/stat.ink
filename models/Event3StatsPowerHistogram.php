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
 * This is the model class for table "event3_stats_power_histogram".
 *
 * @property int $schedule_id
 * @property int $class_value
 * @property int $battles
 *
 * @property EventSchedule3 $schedule
 */
final class Event3StatsPowerHistogram extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'event3_stats_power_histogram';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['schedule_id', 'class_value', 'battles'], 'required'],
            [['schedule_id', 'class_value', 'battles'], 'default', 'value' => null],
            [['schedule_id', 'class_value', 'battles'], 'integer'],
            [['schedule_id', 'class_value'], 'unique', 'targetAttribute' => ['schedule_id', 'class_value']],
            [['schedule_id'], 'exist', 'skipOnError' => true, 'targetClass' => EventSchedule3::class, 'targetAttribute' => ['schedule_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'schedule_id' => 'Schedule ID',
            'class_value' => 'Class Value',
            'battles' => 'Battles',
        ];
    }

    /**
     * @return ActiveQuery<EventSchedule3>
     */
    public function getSchedule(): ActiveQuery
    {
        return $this->hasOne(EventSchedule3::class, ['id' => 'schedule_id']);
    }
}
