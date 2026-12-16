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
 * This is the model class for table "event3_stats_power_period_histogram".
 *
 * @property int $period_id
 * @property int $class_value
 * @property int $battles
 *
 * @property EventPeriod3 $period
 */
final class Event3StatsPowerPeriodHistogram extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'event3_stats_power_period_histogram';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['period_id', 'class_value', 'battles'], 'required'],
            [['period_id', 'class_value', 'battles'], 'default', 'value' => null],
            [['period_id', 'class_value', 'battles'], 'integer'],
            [['period_id', 'class_value'], 'unique', 'targetAttribute' => ['period_id', 'class_value']],
            [['period_id'], 'exist', 'skipOnError' => true, 'targetClass' => EventPeriod3::class, 'targetAttribute' => ['period_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'period_id' => 'Period ID',
            'class_value' => 'Class Value',
            'battles' => 'Battles',
        ];
    }

    /**
     * @return ActiveQuery<EventPeriod3>
     */
    public function getPeriod(): ActiveQuery
    {
        return $this->hasOne(EventPeriod3::class, ['id' => 'period_id']);
    }
}
