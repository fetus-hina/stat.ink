<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\Schedule2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "schedule2".
 *
 * @property int $id
 * @property int $period
 * @property int $mode_id
 * @property int $rule_id
 *
 * @property Map2[] $maps
 * @property ScheduleMode2 $mode
 * @property Rule2 $rule
 * @property ScheduleMap2[] $scheduleMap2s
 */
final class Schedule2 extends ActiveRecord
{
    use Schedule2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'schedule2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['period', 'mode_id', 'rule_id'], 'required'],
            [['period', 'mode_id', 'rule_id'], 'default', 'value' => null],
            [['period', 'mode_id', 'rule_id'], 'integer'],
            [['period', 'mode_id'], 'unique', 'targetAttribute' => ['period', 'mode_id']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule2::class, 'targetAttribute' => ['rule_id' => 'id']],
            [['mode_id'], 'exist', 'skipOnError' => true, 'targetClass' => ScheduleMode2::class, 'targetAttribute' => ['mode_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'period' => 'Period',
            'mode_id' => 'Mode ID',
            'rule_id' => 'Rule ID',
        ];
    }

    /**
     * @return ActiveQuery<Map2>
     */
    public function getMaps(): ActiveQuery
    {
        return $this->hasMany(Map2::class, ['id' => 'map_id'])->viaTable('schedule_map2', ['schedule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<ScheduleMode2>
     */
    public function getMode(): ActiveQuery
    {
        return $this->hasOne(ScheduleMode2::class, ['id' => 'mode_id']);
    }

    /**
     * @return ActiveQuery<Rule2>
     */
    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule2::class, ['id' => 'rule_id']);
    }

    /**
     * @return ActiveQuery<ScheduleMap2>
     */
    public function getScheduleMap2s(): ActiveQuery
    {
        return $this->hasMany(ScheduleMap2::class, ['schedule_id' => 'id']);
    }
}
