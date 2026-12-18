<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "schedule_map2".
 *
 * @property int $schedule_id
 * @property int $map_id
 *
 * @property Map2 $map
 * @property Schedule2 $schedule
 */
final class ScheduleMap2 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'schedule_map2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['schedule_id', 'map_id'], 'required'],
            [['schedule_id', 'map_id'], 'default', 'value' => null],
            [['schedule_id', 'map_id'], 'integer'],
            [['schedule_id', 'map_id'], 'unique', 'targetAttribute' => ['schedule_id', 'map_id']],
            [['map_id'], 'exist', 'skipOnError' => true, 'targetClass' => Map2::class, 'targetAttribute' => ['map_id' => 'id']],
            [['schedule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Schedule2::class, 'targetAttribute' => ['schedule_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'schedule_id' => 'Schedule ID',
            'map_id' => 'Map ID',
        ];
    }

    /**
     * @return ActiveQuery<Map2>
     */
    public function getMap(): ActiveQuery
    {
        return $this->hasOne(Map2::class, ['id' => 'map_id']);
    }

    /**
     * @return ActiveQuery<Schedule2>
     */
    public function getSchedule(): ActiveQuery
    {
        return $this->hasOne(Schedule2::class, ['id' => 'schedule_id']);
    }
}
