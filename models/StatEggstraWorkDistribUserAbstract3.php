<?php

/**
 * @copyright Copyright (C) 2024-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "stat_eggstra_work_distrib_user_abstract3".
 *
 * @property int $schedule_id
 * @property int $users
 * @property float|null $average
 * @property float|null $stddev
 * @property int|null $min
 * @property int|null $p05
 * @property int|null $p25
 * @property int|null $p50
 * @property int|null $p75
 * @property int|null $p80
 * @property int|null $p95
 * @property int|null $max
 * @property int|null $histogram_width
 *
 * @property SalmonSchedule3 $schedule
 */
final class StatEggstraWorkDistribUserAbstract3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_eggstra_work_distrib_user_abstract3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['average', 'stddev', 'min', 'p05', 'p25', 'p50', 'p75', 'p80', 'p95', 'max', 'histogram_width'], 'default', 'value' => null],
            [['schedule_id', 'users'], 'required'],
            [['schedule_id', 'users', 'min', 'p05', 'p25', 'p50', 'p75', 'p80', 'p95', 'max', 'histogram_width'], 'default', 'value' => null],
            [['schedule_id', 'users', 'min', 'p05', 'p25', 'p50', 'p75', 'p80', 'p95', 'max', 'histogram_width'], 'integer'],
            [['average', 'stddev'], 'number'],
            [['schedule_id'], 'unique'],
            [['schedule_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonSchedule3::class, 'targetAttribute' => ['schedule_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'schedule_id' => 'Schedule ID',
            'users' => 'Users',
            'average' => 'Average',
            'stddev' => 'Stddev',
            'min' => 'Min',
            'p05' => 'P05',
            'p25' => 'P25',
            'p50' => 'P50',
            'p75' => 'P75',
            'p80' => 'P80',
            'p95' => 'P95',
            'max' => 'Max',
            'histogram_width' => 'Histogram Width',
        ];
    }

    /**
     * @return ActiveQuery<SalmonSchedule3>
     */
    public function getSchedule(): ActiveQuery
    {
        return $this->hasOne(SalmonSchedule3::class, ['id' => 'schedule_id']);
    }
}
