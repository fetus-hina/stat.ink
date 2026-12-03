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
 * @property integer $schedule_id
 * @property integer $users
 * @property double|null $average
 * @property double|null $stddev
 * @property integer|null $min
 * @property integer|null $p05
 * @property integer|null $p25
 * @property integer|null $p50
 * @property integer|null $p75
 * @property integer|null $p80
 * @property integer|null $p95
 * @property integer|null $max
 * @property integer|null $histogram_width
 *
 * @property SalmonSchedule3 $schedule
 */
class StatEggstraWorkDistribUserAbstract3 extends ActiveRecord
{
    #[Override]
    public static function tableName()
    {
        return 'stat_eggstra_work_distrib_user_abstract3';
    }

    #[Override]
    public function rules()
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
    public function attributeLabels()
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

    public function getSchedule(): ActiveQuery
    {
        return $this->hasOne(SalmonSchedule3::class, ['id' => 'schedule_id']);
    }
}
