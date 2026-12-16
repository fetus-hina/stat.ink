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
 * This is the model class for table "event3_stats_power_period".
 *
 * @property int $period_id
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
 * @property float|null $p80
 * @property float|null $p95
 * @property float|null $maximum
 *
 * @property EventPeriod3 $period
 */
final class Event3StatsPowerPeriod extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'event3_stats_power_period';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['stddev', 'minimum', 'p05', 'p25', 'p50', 'p75', 'p80', 'p95', 'maximum'], 'default', 'value' => null],
            [['period_id', 'users', 'battles', 'agg_battles', 'average'], 'required'],
            [['period_id', 'users', 'battles', 'agg_battles'], 'default', 'value' => null],
            [['period_id', 'users', 'battles', 'agg_battles'], 'integer'],
            [['average', 'stddev', 'minimum', 'p05', 'p25', 'p50', 'p75', 'p80', 'p95', 'maximum'], 'number'],
            [['period_id'], 'unique'],
            [['period_id'], 'exist', 'skipOnError' => true, 'targetClass' => EventPeriod3::class, 'targetAttribute' => ['period_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'period_id' => 'Period ID',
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
            'p80' => 'P80',
            'p95' => 'P95',
            'maximum' => 'Maximum',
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
