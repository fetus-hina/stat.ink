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
 * This is the model class for table "stat_bigrun_distrib_job_abstract3".
 *
 * @property int $schedule_id
 * @property int $users
 * @property int $jobs
 * @property float $average
 * @property float|null $stddev
 * @property int $clear_jobs
 * @property float|null $clear_average
 * @property float|null $clear_stddev
 * @property int|null $min
 * @property int|null $p05
 * @property int|null $p25
 * @property int|null $p50
 * @property int|null $p75
 * @property int|null $p80
 * @property int|null $p95
 * @property int|null $max
 * @property int|null $histogram_width
 * @property int|null $w1_failed_jobs
 * @property float|null $w1_failed_average
 * @property float|null $w1_failed_stddev
 * @property int|null $w2_failed_jobs
 * @property float|null $w2_failed_average
 * @property float|null $w2_failed_stddev
 * @property int|null $w3_failed_jobs
 * @property float|null $w3_failed_average
 * @property float|null $w3_failed_stddev
 *
 * @property SalmonSchedule3 $schedule
 */
final class StatBigrunDistribJobAbstract3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_bigrun_distrib_job_abstract3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['stddev', 'clear_average', 'clear_stddev', 'min', 'p05', 'p25', 'p50', 'p75', 'p80', 'p95', 'max', 'histogram_width', 'w1_failed_jobs', 'w1_failed_average', 'w1_failed_stddev', 'w2_failed_jobs', 'w2_failed_average', 'w2_failed_stddev', 'w3_failed_jobs', 'w3_failed_average', 'w3_failed_stddev'], 'default', 'value' => null],
            [['schedule_id', 'users', 'jobs', 'average', 'clear_jobs'], 'required'],
            [['schedule_id', 'users', 'jobs', 'clear_jobs', 'min', 'p05', 'p25', 'p50', 'p75', 'p80', 'p95', 'max', 'histogram_width', 'w1_failed_jobs', 'w2_failed_jobs', 'w3_failed_jobs'], 'default', 'value' => null],
            [['schedule_id', 'users', 'jobs', 'clear_jobs', 'min', 'p05', 'p25', 'p50', 'p75', 'p80', 'p95', 'max', 'histogram_width', 'w1_failed_jobs', 'w2_failed_jobs', 'w3_failed_jobs'], 'integer'],
            [['average', 'stddev', 'clear_average', 'clear_stddev', 'w1_failed_average', 'w1_failed_stddev', 'w2_failed_average', 'w2_failed_stddev', 'w3_failed_average', 'w3_failed_stddev'], 'number'],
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
            'jobs' => 'Jobs',
            'average' => 'Average',
            'stddev' => 'Stddev',
            'clear_jobs' => 'Clear Jobs',
            'clear_average' => 'Clear Average',
            'clear_stddev' => 'Clear Stddev',
            'min' => 'Min',
            'p05' => 'P05',
            'p25' => 'P25',
            'p50' => 'P50',
            'p75' => 'P75',
            'p80' => 'P80',
            'p95' => 'P95',
            'max' => 'Max',
            'histogram_width' => 'Histogram Width',
            'w1_failed_jobs' => 'W1 Failed Jobs',
            'w1_failed_average' => 'W1 Failed Average',
            'w1_failed_stddev' => 'W1 Failed Stddev',
            'w2_failed_jobs' => 'W2 Failed Jobs',
            'w2_failed_average' => 'W2 Failed Average',
            'w2_failed_stddev' => 'W2 Failed Stddev',
            'w3_failed_jobs' => 'W3 Failed Jobs',
            'w3_failed_average' => 'W3 Failed Average',
            'w3_failed_stddev' => 'W3 Failed Stddev',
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
