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

/**
 * This is the model class for table "special3".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int $rank
 *
 * @property Event3StatsSpecial[] $event3StatsSpecials
 * @property Salmon3UserStatsSpecial[] $salmon3UserStatsSpecials
 * @property SalmonPlayer3[] $salmonPlayer3s
 * @property SalmonSpecialUse3[] $salmonSpecialUse3s
 * @property EventSchedule3[] $schedules
 * @property Special3Alias[] $special3Aliases
 * @property StatSpecialUse3[] $statSpecialUse3s
 * @property StatSpecialUseCount3[] $statSpecialUseCount3s
 * @property UserBadge3Special[] $userBadge3Specials
 * @property User[] $users
 * @property User[] $users0
 * @property SalmonWave3[] $waves
 * @property Weapon3[] $weapon3s
 */
final class Special3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'special3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name', 'rank'], 'required'],
            [['rank'], 'default', 'value' => null],
            [['rank'], 'integer'],
            [['key'], 'string', 'max' => 32],
            [['name'], 'string', 'max' => 48],
            [['key'], 'unique'],
            [['name'], 'unique'],
            [['rank'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
            'rank' => 'Rank',
        ];
    }

    /**
     * @return ActiveQuery<Event3StatsSpecial>
     */
    public function getEvent3StatsSpecials(): ActiveQuery
    {
        return $this->hasMany(Event3StatsSpecial::class, ['special_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3UserStatsSpecial>
     */
    public function getSalmon3UserStatsSpecials(): ActiveQuery
    {
        return $this->hasMany(Salmon3UserStatsSpecial::class, ['special_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonPlayer3>
     */
    public function getSalmonPlayer3s(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayer3::class, ['special_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonSpecialUse3>
     */
    public function getSalmonSpecialUse3s(): ActiveQuery
    {
        return $this->hasMany(SalmonSpecialUse3::class, ['special_id' => 'id']);
    }

    /**
     * @return ActiveQuery<EventSchedule3>
     */
    public function getSchedules(): ActiveQuery
    {
        return $this->hasMany(EventSchedule3::class, ['id' => 'schedule_id'])->viaTable('event3_stats_special', ['special_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Special3Alias>
     */
    public function getSpecial3Aliases(): ActiveQuery
    {
        return $this->hasMany(Special3Alias::class, ['special_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSpecialUse3>
     */
    public function getStatSpecialUse3s(): ActiveQuery
    {
        return $this->hasMany(StatSpecialUse3::class, ['special_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSpecialUseCount3>
     */
    public function getStatSpecialUseCount3s(): ActiveQuery
    {
        return $this->hasMany(StatSpecialUseCount3::class, ['special_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserBadge3Special>
     */
    public function getUserBadge3Specials(): ActiveQuery
    {
        return $this->hasMany(UserBadge3Special::class, ['special_id' => 'id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUsers(): ActiveQuery
    {
        return $this->hasMany(User::class, ['id' => 'user_id'])->viaTable('salmon3_user_stats_special', ['special_id' => 'id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUsers0(): ActiveQuery
    {
        return $this->hasMany(User::class, ['id' => 'user_id'])->viaTable('user_badge3_special', ['special_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonWave3>
     */
    public function getWaves(): ActiveQuery
    {
        return $this->hasMany(SalmonWave3::class, ['id' => 'wave_id'])->viaTable('salmon_special_use3', ['special_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Weapon3>
     */
    public function getWeapon3s(): ActiveQuery
    {
        return $this->hasMany(Weapon3::class, ['special_id' => 'id']);
    }
}
