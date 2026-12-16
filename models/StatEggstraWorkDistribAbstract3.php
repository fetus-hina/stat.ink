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
 * This is the model class for table "stat_eggstra_work_distrib_abstract3".
 *
 * @property int $schedule_id
 * @property int $users
 * @property float $average
 * @property float|null $stddev
 * @property int|null $min
 * @property int|null $q1
 * @property int|null $median
 * @property int|null $q3
 * @property int|null $max
 * @property int|null $top_5_pct
 * @property int|null $top_20_pct
 *
 * @property SalmonSchedule3 $schedule
 */
final class StatEggstraWorkDistribAbstract3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_eggstra_work_distrib_abstract3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['schedule_id', 'users', 'average'], 'required'],
            [['schedule_id', 'users', 'min', 'q1', 'median', 'q3', 'max', 'top_5_pct', 'top_20_pct'], 'default', 'value' => null],
            [['schedule_id', 'users', 'min', 'q1', 'median', 'q3', 'max', 'top_5_pct', 'top_20_pct'], 'integer'],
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
            'q1' => 'Q1',
            'median' => 'Median',
            'q3' => 'Q3',
            'max' => 'Max',
            'top_5_pct' => 'Top 5 Pct',
            'top_20_pct' => 'Top 20 Pct',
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
