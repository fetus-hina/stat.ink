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
 * This is the model class for table "event3_stats_special".
 *
 * @property int $schedule_id
 * @property int $special_id
 * @property int $battles
 * @property int $wins
 * @property float|null $avg_kill
 * @property float|null $sd_kill
 * @property int $min_kill
 * @property int|null $p05_kill
 * @property int|null $p25_kill
 * @property int|null $p50_kill
 * @property int|null $p75_kill
 * @property int|null $p95_kill
 * @property int $max_kill
 * @property int|null $mode_kill
 * @property float|null $avg_assist
 * @property float|null $sd_assist
 * @property int $min_assist
 * @property int|null $p05_assist
 * @property int|null $p25_assist
 * @property int|null $p50_assist
 * @property int|null $p75_assist
 * @property int|null $p95_assist
 * @property int $max_assist
 * @property int|null $mode_assist
 * @property float|null $avg_death
 * @property float|null $sd_death
 * @property int $min_death
 * @property int|null $p05_death
 * @property int|null $p25_death
 * @property int|null $p50_death
 * @property int|null $p75_death
 * @property int|null $p95_death
 * @property int $max_death
 * @property int|null $mode_death
 * @property float|null $avg_special
 * @property float|null $sd_special
 * @property int $min_special
 * @property int|null $p05_special
 * @property int|null $p25_special
 * @property int|null $p50_special
 * @property int|null $p75_special
 * @property int|null $p95_special
 * @property int $max_special
 * @property int|null $mode_special
 * @property float|null $avg_inked
 * @property float|null $sd_inked
 * @property int $min_inked
 * @property int|null $p05_inked
 * @property int|null $p25_inked
 * @property int|null $p50_inked
 * @property int|null $p75_inked
 * @property int|null $p95_inked
 * @property int $max_inked
 *
 * @property EventSchedule3 $schedule
 * @property Special3 $special
 */
final class Event3StatsSpecial extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'event3_stats_special';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['avg_kill', 'sd_kill', 'p05_kill', 'p25_kill', 'p50_kill', 'p75_kill', 'p95_kill', 'mode_kill', 'avg_assist', 'sd_assist', 'p05_assist', 'p25_assist', 'p50_assist', 'p75_assist', 'p95_assist', 'mode_assist', 'avg_death', 'sd_death', 'p05_death', 'p25_death', 'p50_death', 'p75_death', 'p95_death', 'mode_death', 'avg_special', 'sd_special', 'p05_special', 'p25_special', 'p50_special', 'p75_special', 'p95_special', 'mode_special', 'avg_inked', 'sd_inked', 'p05_inked', 'p25_inked', 'p50_inked', 'p75_inked', 'p95_inked'], 'default', 'value' => null],
            [['schedule_id', 'special_id', 'battles', 'wins', 'min_kill', 'max_kill', 'min_assist', 'max_assist', 'min_death', 'max_death', 'min_special', 'max_special', 'min_inked', 'max_inked'], 'required'],
            [['schedule_id', 'special_id', 'battles', 'wins', 'min_kill', 'p05_kill', 'p25_kill', 'p50_kill', 'p75_kill', 'p95_kill', 'max_kill', 'mode_kill', 'min_assist', 'p05_assist', 'p25_assist', 'p50_assist', 'p75_assist', 'p95_assist', 'max_assist', 'mode_assist', 'min_death', 'p05_death', 'p25_death', 'p50_death', 'p75_death', 'p95_death', 'max_death', 'mode_death', 'min_special', 'p05_special', 'p25_special', 'p50_special', 'p75_special', 'p95_special', 'max_special', 'mode_special', 'min_inked', 'p05_inked', 'p25_inked', 'p50_inked', 'p75_inked', 'p95_inked', 'max_inked'], 'default', 'value' => null],
            [['schedule_id', 'special_id', 'battles', 'wins', 'min_kill', 'p05_kill', 'p25_kill', 'p50_kill', 'p75_kill', 'p95_kill', 'max_kill', 'mode_kill', 'min_assist', 'p05_assist', 'p25_assist', 'p50_assist', 'p75_assist', 'p95_assist', 'max_assist', 'mode_assist', 'min_death', 'p05_death', 'p25_death', 'p50_death', 'p75_death', 'p95_death', 'max_death', 'mode_death', 'min_special', 'p05_special', 'p25_special', 'p50_special', 'p75_special', 'p95_special', 'max_special', 'mode_special', 'min_inked', 'p05_inked', 'p25_inked', 'p50_inked', 'p75_inked', 'p95_inked', 'max_inked'], 'integer'],
            [['avg_kill', 'sd_kill', 'avg_assist', 'sd_assist', 'avg_death', 'sd_death', 'avg_special', 'sd_special', 'avg_inked', 'sd_inked'], 'number'],
            [['schedule_id', 'battles', 'wins', 'special_id'], 'unique', 'targetAttribute' => ['schedule_id', 'battles', 'wins', 'special_id']],
            [['schedule_id', 'special_id'], 'unique', 'targetAttribute' => ['schedule_id', 'special_id']],
            [['schedule_id'], 'exist', 'skipOnError' => true, 'targetClass' => EventSchedule3::class, 'targetAttribute' => ['schedule_id' => 'id']],
            [['special_id'], 'exist', 'skipOnError' => true, 'targetClass' => Special3::class, 'targetAttribute' => ['special_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'schedule_id' => 'Schedule ID',
            'special_id' => 'Special ID',
            'battles' => 'Battles',
            'wins' => 'Wins',
            'avg_kill' => 'Avg Kill',
            'sd_kill' => 'Sd Kill',
            'min_kill' => 'Min Kill',
            'p05_kill' => 'P05 Kill',
            'p25_kill' => 'P25 Kill',
            'p50_kill' => 'P50 Kill',
            'p75_kill' => 'P75 Kill',
            'p95_kill' => 'P95 Kill',
            'max_kill' => 'Max Kill',
            'mode_kill' => 'Mode Kill',
            'avg_assist' => 'Avg Assist',
            'sd_assist' => 'Sd Assist',
            'min_assist' => 'Min Assist',
            'p05_assist' => 'P05 Assist',
            'p25_assist' => 'P25 Assist',
            'p50_assist' => 'P50 Assist',
            'p75_assist' => 'P75 Assist',
            'p95_assist' => 'P95 Assist',
            'max_assist' => 'Max Assist',
            'mode_assist' => 'Mode Assist',
            'avg_death' => 'Avg Death',
            'sd_death' => 'Sd Death',
            'min_death' => 'Min Death',
            'p05_death' => 'P05 Death',
            'p25_death' => 'P25 Death',
            'p50_death' => 'P50 Death',
            'p75_death' => 'P75 Death',
            'p95_death' => 'P95 Death',
            'max_death' => 'Max Death',
            'mode_death' => 'Mode Death',
            'avg_special' => 'Avg Special',
            'sd_special' => 'Sd Special',
            'min_special' => 'Min Special',
            'p05_special' => 'P05 Special',
            'p25_special' => 'P25 Special',
            'p50_special' => 'P50 Special',
            'p75_special' => 'P75 Special',
            'p95_special' => 'P95 Special',
            'max_special' => 'Max Special',
            'mode_special' => 'Mode Special',
            'avg_inked' => 'Avg Inked',
            'sd_inked' => 'Sd Inked',
            'min_inked' => 'Min Inked',
            'p05_inked' => 'P05 Inked',
            'p25_inked' => 'P25 Inked',
            'p50_inked' => 'P50 Inked',
            'p75_inked' => 'P75 Inked',
            'p95_inked' => 'P95 Inked',
            'max_inked' => 'Max Inked',
        ];
    }

    /**
     * @return ActiveQuery<EventSchedule3>
     */
    public function getSchedule(): ActiveQuery
    {
        return $this->hasOne(EventSchedule3::class, ['id' => 'schedule_id']);
    }

    /**
     * @return ActiveQuery<Special3>
     */
    public function getSpecial(): ActiveQuery
    {
        return $this->hasOne(Special3::class, ['id' => 'special_id']);
    }
}
