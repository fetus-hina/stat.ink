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
 * This is the model class for table "event3_stats_power".
 *
 * @property int $schedule_id
 * @property int $users
 * @property int $battles
 * @property int $agg_battles
 * @property float $average
 * @property float|null $stddev
 * @property float|null $minimum
 * @property float|null $p05
 * @property float|null $p25
 * @property float|null $p50
 * @property float|null $p75
 * @property float|null $p95
 * @property float|null $maximum
 * @property int|null $histogram_width
 * @property float|null $p80
 *
 * @property EventSchedule3 $schedule
 */
final class Event3StatsPower extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'event3_stats_power';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['stddev', 'minimum', 'p05', 'p25', 'p50', 'p75', 'p95', 'maximum', 'histogram_width', 'p80'], 'default', 'value' => null],
            [['schedule_id', 'users', 'battles', 'agg_battles', 'average'], 'required'],
            [['schedule_id', 'users', 'battles', 'agg_battles', 'histogram_width'], 'default', 'value' => null],
            [['schedule_id', 'users', 'battles', 'agg_battles', 'histogram_width'], 'integer'],
            [['average', 'stddev', 'minimum', 'p05', 'p25', 'p50', 'p75', 'p95', 'maximum', 'p80'], 'number'],
            [['schedule_id'], 'unique'],
            [['schedule_id'], 'exist', 'skipOnError' => true, 'targetClass' => EventSchedule3::class, 'targetAttribute' => ['schedule_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'schedule_id' => 'Schedule ID',
            'users' => 'Users',
            'battles' => 'Battles',
            'agg_battles' => 'Agg Battles',
            'average' => 'Average',
            'stddev' => 'Stddev',
            'minimum' => 'Minimum',
            'p05' => 'P05',
            'p25' => 'P25',
            'p50' => 'P50',
            'p75' => 'P75',
            'p95' => 'P95',
            'maximum' => 'Maximum',
            'histogram_width' => 'Histogram Width',
            'p80' => 'P80',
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
