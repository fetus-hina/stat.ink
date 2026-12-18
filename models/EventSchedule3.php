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
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "event_schedule3".
 *
 * @property int $id
 * @property int $event_id
 * @property int $rule_id
 * @property-read string $start_at
 * @property-write string|ExpressionInterface $start_at
 * @property-read string $end_at
 * @property-write string|ExpressionInterface $end_at
 *
 * @property Event3 $event
 * @property Event3StatsPower|null $event3StatsPower
 * @property Event3StatsPowerHistogram[] $event3StatsPowerHistograms
 * @property Event3StatsSpecial[] $event3StatsSpecials
 * @property Event3StatsWeapon[] $event3StatsWeapons
 * @property EventMap3[] $eventMap3s
 * @property EventPeriod3[] $eventPeriod3s
 * @property Map3[] $maps
 * @property Rule3 $rule
 * @property Special3[] $specials
 * @property Weapon3[] $weapons
 */
final class EventSchedule3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'event_schedule3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['event_id', 'rule_id', 'start_at', 'end_at'], 'required'],
            [['event_id', 'rule_id'], 'default', 'value' => null],
            [['event_id', 'rule_id'], 'integer'],
            [['start_at', 'end_at'], 'safe'],
            [['event_id'], 'exist', 'skipOnError' => true, 'targetClass' => Event3::class, 'targetAttribute' => ['event_id' => 'id']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule3::class, 'targetAttribute' => ['rule_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'event_id' => 'Event ID',
            'rule_id' => 'Rule ID',
            'start_at' => 'Start At',
            'end_at' => 'End At',
        ];
    }

    /**
     * @return ActiveQuery<Event3>
     */
    public function getEvent(): ActiveQuery
    {
        return $this->hasOne(Event3::class, ['id' => 'event_id']);
    }

    /**
     * @return ActiveQuery<Event3StatsPower>
     */
    public function getEvent3StatsPower(): ActiveQuery
    {
        return $this->hasOne(Event3StatsPower::class, ['schedule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Event3StatsPowerHistogram>
     */
    public function getEvent3StatsPowerHistograms(): ActiveQuery
    {
        return $this->hasMany(Event3StatsPowerHistogram::class, ['schedule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Event3StatsSpecial>
     */
    public function getEvent3StatsSpecials(): ActiveQuery
    {
        return $this->hasMany(Event3StatsSpecial::class, ['schedule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Event3StatsWeapon>
     */
    public function getEvent3StatsWeapons(): ActiveQuery
    {
        return $this->hasMany(Event3StatsWeapon::class, ['schedule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<EventMap3>
     */
    public function getEventMap3s(): ActiveQuery
    {
        return $this->hasMany(EventMap3::class, ['schedule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<EventPeriod3>
     */
    public function getEventPeriod3s(): ActiveQuery
    {
        return $this->hasMany(EventPeriod3::class, ['schedule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Map3>
     */
    public function getMaps(): ActiveQuery
    {
        return $this->hasMany(Map3::class, ['id' => 'map_id'])->viaTable('event_map3', ['schedule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Rule3>
     */
    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule3::class, ['id' => 'rule_id']);
    }

    /**
     * @return ActiveQuery<Special3>
     */
    public function getSpecials(): ActiveQuery
    {
        return $this->hasMany(Special3::class, ['id' => 'special_id'])->viaTable('event3_stats_special', ['schedule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Weapon3>
     */
    public function getWeapons(): ActiveQuery
    {
        return $this->hasMany(Weapon3::class, ['id' => 'weapon_id'])->viaTable('event3_stats_weapon', ['schedule_id' => 'id']);
    }
}
