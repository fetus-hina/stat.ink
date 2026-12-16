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
 * This is the model class for table "user_stat3".
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $lobby_id
 * @property int $battles
 * @property int $agg_battles
 * @property int $agg_seconds
 * @property int $wins
 * @property int $kills
 * @property int $assists
 * @property int $deaths
 * @property int $specials
 * @property int $inked
 * @property int $max_inked
 * @property int|null $peak_rank_id
 * @property int|null $peak_s_plus
 * @property-read numeric-string|null $peak_x_power
 * @property-write float|string|null $peak_x_power
 * @property-read numeric-string|null $peak_fest_power
 * @property-write float|string|null $peak_fest_power
 * @property-read string|null $peak_season
 * @property-write string|ExpressionInterface|null $peak_season
 * @property int|null $current_rank_id
 * @property int|null $current_s_plus
 * @property-read numeric-string|null $current_x_power
 * @property-write float|string|null $current_x_power
 * @property-read string|null $current_season
 * @property-write string|ExpressionInterface|null $current_season
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 *
 * @property Rank3|null $currentRank
 * @property Lobby3|null $lobby
 * @property Rank3|null $peakRank
 * @property User $user
 */
final class UserStat3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'user_stat3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['lobby_id', 'peak_rank_id', 'peak_s_plus', 'peak_x_power', 'peak_fest_power', 'peak_season', 'current_rank_id', 'current_s_plus', 'current_x_power', 'current_season'], 'default', 'value' => null],
            [['id', 'user_id', 'battles', 'agg_battles', 'agg_seconds', 'wins', 'kills', 'assists', 'deaths', 'specials', 'inked', 'max_inked', 'updated_at'], 'required'],
            [['id', 'user_id', 'lobby_id', 'battles', 'agg_battles', 'agg_seconds', 'wins', 'kills', 'assists', 'deaths', 'specials', 'inked', 'max_inked', 'peak_rank_id', 'peak_s_plus', 'current_rank_id', 'current_s_plus'], 'default', 'value' => null],
            [['id', 'user_id', 'lobby_id', 'battles', 'agg_battles', 'agg_seconds', 'wins', 'kills', 'assists', 'deaths', 'specials', 'inked', 'max_inked', 'peak_rank_id', 'peak_s_plus', 'current_rank_id', 'current_s_plus'], 'integer'],
            [['peak_x_power', 'peak_fest_power', 'current_x_power'], 'number'],
            [['peak_season', 'current_season', 'updated_at'], 'safe'],
            [['user_id', 'lobby_id'], 'unique', 'targetAttribute' => ['user_id', 'lobby_id']],
            [['id'], 'unique'],
            [['lobby_id'], 'exist', 'skipOnError' => true, 'targetClass' => Lobby3::class, 'targetAttribute' => ['lobby_id' => 'id']],
            [['peak_rank_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rank3::class, 'targetAttribute' => ['peak_rank_id' => 'id']],
            [['current_rank_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rank3::class, 'targetAttribute' => ['current_rank_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'lobby_id' => 'Lobby ID',
            'battles' => 'Battles',
            'agg_battles' => 'Agg Battles',
            'agg_seconds' => 'Agg Seconds',
            'wins' => 'Wins',
            'kills' => 'Kills',
            'assists' => 'Assists',
            'deaths' => 'Deaths',
            'specials' => 'Specials',
            'inked' => 'Inked',
            'max_inked' => 'Max Inked',
            'peak_rank_id' => 'Peak Rank ID',
            'peak_s_plus' => 'Peak S Plus',
            'peak_x_power' => 'Peak X Power',
            'peak_fest_power' => 'Peak Fest Power',
            'peak_season' => 'Peak Season',
            'current_rank_id' => 'Current Rank ID',
            'current_s_plus' => 'Current S Plus',
            'current_x_power' => 'Current X Power',
            'current_season' => 'Current Season',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * @return ActiveQuery<Rank3>
     */
    public function getCurrentRank(): ActiveQuery
    {
        return $this->hasOne(Rank3::class, ['id' => 'current_rank_id']);
    }

    /**
     * @return ActiveQuery<Lobby3>
     */
    public function getLobby(): ActiveQuery
    {
        return $this->hasOne(Lobby3::class, ['id' => 'lobby_id']);
    }

    /**
     * @return ActiveQuery<Rank3>
     */
    public function getPeakRank(): ActiveQuery
    {
        return $this->hasOne(Rank3::class, ['id' => 'peak_rank_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
