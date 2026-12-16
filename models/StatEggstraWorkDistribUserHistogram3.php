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
 * This is the model class for table "stat_eggstra_work_distrib_user_histogram3".
 *
 * @property int $schedule_id
 * @property int $class_value
 * @property int $count
 *
 * @property SalmonSchedule3 $schedule
 */
final class StatEggstraWorkDistribUserHistogram3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_eggstra_work_distrib_user_histogram3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['schedule_id', 'class_value', 'count'], 'required'],
            [['schedule_id', 'class_value', 'count'], 'default', 'value' => null],
            [['schedule_id', 'class_value', 'count'], 'integer'],
            [['schedule_id', 'class_value'], 'unique', 'targetAttribute' => ['schedule_id', 'class_value']],
            [['schedule_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonSchedule3::class, 'targetAttribute' => ['schedule_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'schedule_id' => 'Schedule ID',
            'class_value' => 'Class Value',
            'count' => 'Count',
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
