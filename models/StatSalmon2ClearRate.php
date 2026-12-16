<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "stat_salmon2_clear_rate".
 *
 * @property int $stage_id
 * @property int $plays
 * @property numeric-string $avg_clear_waves
 * @property numeric-string $sd_clear_waves
 * @property int $cleared
 * @property int $fail_wave1
 * @property int $fail_wave2
 * @property int $fail_wave3
 * @property int $fail_wiped
 * @property int $fail_timed
 * @property numeric-string|null $avg_golden_eggs
 * @property numeric-string|null $sd_golden_eggs
 * @property numeric-string|null $avg_power_eggs
 * @property numeric-string|null $sd_power_eggs
 * @property numeric-string|null $avg_deaths
 * @property numeric-string|null $sd_deaths
 * @property string $last_data_at
 *
 * @property SalmonMap2 $stage
 */
final class StatSalmon2ClearRate extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_salmon2_clear_rate';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['stage_id', 'plays', 'avg_clear_waves', 'sd_clear_waves', 'cleared'], 'required'],
            [['fail_wave1', 'fail_wave2', 'fail_wave3', 'fail_wiped', 'fail_timed'], 'required'],
            [['last_data_at'], 'required'],
            [['stage_id', 'plays', 'cleared', 'fail_wave1', 'fail_wave2', 'fail_wave3'], 'default',
                'value' => null,
            ],
            [['fail_wiped', 'fail_timed'], 'default',
                'value' => null,
            ],
            [['stage_id', 'plays', 'cleared', 'fail_wave1', 'fail_wave2', 'fail_wave3'], 'integer'],
            [['fail_wiped', 'fail_timed'], 'integer'],
            [['avg_clear_waves', 'sd_clear_waves', 'avg_golden_eggs', 'sd_golden_eggs'], 'number'],
            [['avg_power_eggs', 'sd_power_eggs', 'avg_deaths', 'sd_deaths'], 'number'],
            [['last_data_at'], 'safe'],
            [['stage_id'], 'unique'],
            [['stage_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => SalmonMap2::class,
                'targetAttribute' => ['stage_id' => 'id'],
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'stage_id' => 'Stage ID',
            'plays' => 'Plays',
            'avg_clear_waves' => 'Avg Clear Waves',
            'sd_clear_waves' => 'Sd Clear Waves',
            'cleared' => 'Cleared',
            'fail_wave1' => 'Fail Wave1',
            'fail_wave2' => 'Fail Wave2',
            'fail_wave3' => 'Fail Wave3',
            'fail_wiped' => 'Fail Wiped',
            'fail_timed' => 'Fail Timed',
            'avg_golden_eggs' => 'Avg Golden Eggs',
            'sd_golden_eggs' => 'Sd Golden Eggs',
            'avg_power_eggs' => 'Avg Power Eggs',
            'sd_power_eggs' => 'Sd Power Eggs',
            'avg_deaths' => 'Avg Deaths',
            'sd_deaths' => 'Sd Deaths',
            'last_data_at' => 'Last Data At',
        ];
    }

    /**
     * @return ActiveQuery<SalmonMap2>
     */
    public function getStage(): ActiveQuery
    {
        return $this->hasOne(SalmonMap2::class, ['id' => 'stage_id']);
    }

    /**
     * @return ActiveQuery<StatSalmon2WeaponClearRate>
     */
    public function getWeaponStats(): ActiveQuery
    {
        return $this->hasMany(StatSalmon2WeaponClearRate::class, ['stage_id' => 'stage_id']);
    }
}
