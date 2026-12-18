<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "map3".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string $short_name
 * @property int|null $area
 * @property-read string|null $release_at
 * @property-write string|ExpressionInterface|null $release_at
 * @property bool $bigrun
 *
 * @property Battle3[] $battle3s
 * @property EventMap3[] $eventMap3s
 * @property Knockout3Histogram[] $knockout3Histograms
 * @property Knockout3[] $knockout3s
 * @property Map3Alias[] $map3Aliases
 * @property ScheduleMap3[] $scheduleMap3s
 * @property EventSchedule3[] $schedules
 */
final class Map3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'map3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['area', 'release_at'], 'default', 'value' => null],
            [['bigrun'], 'default', 'value' => 0],
            [['key', 'name', 'short_name'], 'required'],
            [['area'], 'default', 'value' => null],
            [['area'], 'integer'],
            [['release_at'], 'safe'],
            [['bigrun'], 'boolean'],
            [['key'], 'string', 'max' => 32],
            [['name'], 'string', 'max' => 48],
            [['short_name'], 'string', 'max' => 16],
            [['key'], 'unique'],
            [['name'], 'unique'],
            [['short_name'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
            'short_name' => 'Short Name',
            'area' => 'Area',
            'release_at' => 'Release At',
            'bigrun' => 'Bigrun',
        ];
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    public function getBattle3s(): ActiveQuery
    {
        return $this->hasMany(Battle3::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<EventMap3>
     */
    public function getEventMap3s(): ActiveQuery
    {
        return $this->hasMany(EventMap3::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Knockout3Histogram>
     */
    public function getKnockout3Histograms(): ActiveQuery
    {
        return $this->hasMany(Knockout3Histogram::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Knockout3>
     */
    public function getKnockout3s(): ActiveQuery
    {
        return $this->hasMany(Knockout3::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Map3Alias>
     */
    public function getMap3Aliases(): ActiveQuery
    {
        return $this->hasMany(Map3Alias::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<ScheduleMap3>
     */
    public function getScheduleMap3s(): ActiveQuery
    {
        return $this->hasMany(ScheduleMap3::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<EventSchedule3>
     */
    public function getSchedules(): ActiveQuery
    {
        return $this->hasMany(EventSchedule3::class, ['id' => 'schedule_id'])->viaTable('event_map3', ['map_id' => 'id']);
    }
}
