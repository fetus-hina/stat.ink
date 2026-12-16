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
 * This is the model class for table "salmon_map3".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string $short_name
 *
 * @property Salmon3UserStatsEvent[] $salmon3UserStatsEvents
 * @property Salmon3UserStatsGoldenEggIndividualHistogram[] $salmon3UserStatsGoldenEggIndividualHistograms
 * @property Salmon3UserStatsGoldenEggTeamHistogram[] $salmon3UserStatsGoldenEggTeamHistograms
 * @property Salmon3UserStatsGoldenEgg[] $salmon3UserStatsGoldenEggs
 * @property Salmon3[] $salmon3s
 * @property SalmonMap3Alias[] $salmonMap3Aliases
 * @property SalmonSchedule3[] $salmonSchedule3s
 * @property StatSalmon3MapKingTide[] $statSalmon3MapKingTides
 * @property StatSalmon3MapKing[] $statSalmon3MapKings
 * @property StatSalmon3TideEvent[] $statSalmon3TideEvents
 * @property UserBadge3EggsecutiveReached[] $userBadge3EggsecutiveReacheds
 * @property User[] $users
 * @property User[] $users0
 */
final class SalmonMap3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_map3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name', 'short_name'], 'required'],
            [['key'], 'string', 'max' => 32],
            [['name', 'short_name'], 'string', 'max' => 63],
            [['key'], 'unique'],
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
        ];
    }

    /**
     * @return ActiveQuery<Salmon3UserStatsEvent>
     */
    public function getSalmon3UserStatsEvents(): ActiveQuery
    {
        return $this->hasMany(Salmon3UserStatsEvent::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3UserStatsGoldenEggIndividualHistogram>
     */
    public function getSalmon3UserStatsGoldenEggIndividualHistograms(): ActiveQuery
    {
        return $this->hasMany(Salmon3UserStatsGoldenEggIndividualHistogram::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3UserStatsGoldenEggTeamHistogram>
     */
    public function getSalmon3UserStatsGoldenEggTeamHistograms(): ActiveQuery
    {
        return $this->hasMany(Salmon3UserStatsGoldenEggTeamHistogram::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3UserStatsGoldenEgg>
     */
    public function getSalmon3UserStatsGoldenEggs(): ActiveQuery
    {
        return $this->hasMany(Salmon3UserStatsGoldenEgg::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3>
     */
    public function getSalmon3s(): ActiveQuery
    {
        return $this->hasMany(Salmon3::class, ['stage_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonMap3Alias>
     */
    public function getSalmonMap3Aliases(): ActiveQuery
    {
        return $this->hasMany(SalmonMap3Alias::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonSchedule3>
     */
    public function getSalmonSchedule3s(): ActiveQuery
    {
        return $this->hasMany(SalmonSchedule3::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSalmon3MapKingTide>
     */
    public function getStatSalmon3MapKingTides(): ActiveQuery
    {
        return $this->hasMany(StatSalmon3MapKingTide::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSalmon3MapKing>
     */
    public function getStatSalmon3MapKings(): ActiveQuery
    {
        return $this->hasMany(StatSalmon3MapKing::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSalmon3TideEvent>
     */
    public function getStatSalmon3TideEvents(): ActiveQuery
    {
        return $this->hasMany(StatSalmon3TideEvent::class, ['stage_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserBadge3EggsecutiveReached>
     */
    public function getUserBadge3EggsecutiveReacheds(): ActiveQuery
    {
        return $this->hasMany(UserBadge3EggsecutiveReached::class, ['stage_id' => 'id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUsers(): ActiveQuery
    {
        return $this->hasMany(User::class, ['id' => 'user_id'])->viaTable('salmon3_user_stats_golden_egg', ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUsers0(): ActiveQuery
    {
        return $this->hasMany(User::class, ['id' => 'user_id'])->viaTable('user_badge3_eggsecutive_reached', ['stage_id' => 'id']);
    }
}
