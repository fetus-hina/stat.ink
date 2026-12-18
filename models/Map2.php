<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\query\Map2Query;
use app\models\traits\Map2JsonTrait;
use app\models\traits\Map2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "map2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string $short_name
 * @property int|null $area
 * @property-read string|null $release_at
 * @property-write string|ExpressionInterface|null $release_at
 * @property int|null $splatnet
 *
 * @property Battle2[] $battle2s
 * @property Knockout2[] $knockout2s
 * @property ScheduleMap2[] $scheduleMap2s
 * @property Schedule2[] $schedules
 * @property ShiftyMap2[] $shiftyMap2s
 * @property StatWeapon2KdWinRate[] $statWeapon2KdWinRates
 * @property StatWeapon2Result[] $statWeapon2Results
 * @property StatWeapon2UseCountPerMonth[] $statWeapon2UseCountPerMonths
 * @property StatWeapon2UseCountPerWeek[] $statWeapon2UseCountPerWeeks
 * @property StatWeapon2UseCount[] $statWeapon2UseCounts
 */
final class Map2 extends ActiveRecord
{
    use Map2JsonTrait;
    use Map2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'map2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['area', 'release_at', 'splatnet'], 'default', 'value' => null],
            [['key', 'name', 'short_name'], 'required'],
            [['area', 'splatnet'], 'default', 'value' => null],
            [['area', 'splatnet'], 'integer'],
            [['release_at'], 'safe'],
            [['key', 'short_name'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 48],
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
            'splatnet' => 'Splatnet',
        ];
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Knockout2>
     */
    public function getKnockout2s(): ActiveQuery
    {
        return $this->hasMany(Knockout2::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<ScheduleMap2>
     */
    public function getScheduleMap2s(): ActiveQuery
    {
        return $this->hasMany(ScheduleMap2::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Schedule2>
     */
    public function getSchedules(): ActiveQuery
    {
        return $this->hasMany(Schedule2::class, ['id' => 'schedule_id'])->viaTable('schedule_map2', ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<ShiftyMap2>
     */
    public function getShiftyMap2s(): ActiveQuery
    {
        return $this->hasMany(ShiftyMap2::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2KdWinRate>
     */
    public function getStatWeapon2KdWinRates(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2KdWinRate::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2Result>
     */
    public function getStatWeapon2Results(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2Result::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2UseCountPerMonth>
     */
    public function getStatWeapon2UseCountPerMonths(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2UseCountPerMonth::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2UseCountPerWeek>
     */
    public function getStatWeapon2UseCountPerWeeks(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2UseCountPerWeek::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2UseCount>
     */
    public function getStatWeapon2UseCounts(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2UseCount::class, ['map_id' => 'id']);
    }

    #[Override]
    public static function find(): Map2Query
    {
        return new Map2Query(self::class);
    }
}
