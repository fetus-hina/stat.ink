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
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "event_period3".
 *
 * @property int $id
 * @property int $schedule_id
 * @property-read string $start_at
 * @property-write string|ExpressionInterface $start_at
 * @property-read string $end_at
 * @property-write string|ExpressionInterface $end_at
 *
 * @property Event3StatsPowerPeriod|null $event3StatsPowerPeriod
 * @property Event3StatsPowerPeriodHistogram[] $event3StatsPowerPeriodHistograms
 * @property EventSchedule3 $schedule
 */
final class EventPeriod3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'event_period3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['schedule_id', 'start_at', 'end_at'], 'required'],
            [['schedule_id'], 'default', 'value' => null],
            [['schedule_id'], 'integer'],
            [['start_at', 'end_at'], 'safe'],
            [['schedule_id', 'start_at'], 'unique', 'targetAttribute' => ['schedule_id', 'start_at']],
            [['schedule_id'], 'exist', 'skipOnError' => true, 'targetClass' => EventSchedule3::class, 'targetAttribute' => ['schedule_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'schedule_id' => 'Schedule ID',
            'start_at' => 'Start At',
            'end_at' => 'End At',
        ];
    }

    /**
     * @return ActiveQuery<Event3StatsPowerPeriod>
     */
    public function getEvent3StatsPowerPeriod(): ActiveQuery
    {
        return $this->hasOne(Event3StatsPowerPeriod::class, ['period_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Event3StatsPowerPeriodHistogram>
     */
    public function getEvent3StatsPowerPeriodHistograms(): ActiveQuery
    {
        return $this->hasMany(Event3StatsPowerPeriodHistogram::class, ['period_id' => 'id']);
    }

    /**
     * @return ActiveQuery<EventSchedule3>
     */
    public function getSchedule(): ActiveQuery
    {
        return $this->hasOne(EventSchedule3::class, ['id' => 'schedule_id']);
    }
}
