<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\behaviors\TimestampBehavior;
use app\models\traits\UserStat2JsonTrait;
use app\models\traits\UserStat2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "user_stat2".
 *
 * @property int $user_id
 * @property int $battles
 * @property int $have_win_lose
 * @property int $win_battles
 * @property int $have_kill_death
 * @property int $kill
 * @property int $death
 * @property int $have_kill_death_time
 * @property int $kill_with_time
 * @property int $death_with_time
 * @property int $total_seconds
 * @property int $turf_battles
 * @property int $turf_have_win_lose
 * @property int $turf_win_battles
 * @property int $turf_have_kill_death
 * @property int $turf_kill
 * @property int $turf_death
 * @property int $turf_have_inked
 * @property int $turf_total_inked
 * @property int $turf_max_inked
 * @property int $gachi_battles
 * @property int $gachi_have_win_lose
 * @property int $gachi_win_battles
 * @property int $gachi_have_kill_death
 * @property int $gachi_kill
 * @property int $gachi_death
 * @property int $gachi_kill_death_time
 * @property int $gachi_kill_with_time
 * @property int $gachi_death_with_time
 * @property int $gachi_total_seconds
 * @property int $area_rank_peak
 * @property int $yagura_rank_peak
 * @property int $hoko_rank_peak
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 * @property int $asari_rank_peak
 * @property int|null $area_current_rank
 * @property int|null $yagura_current_rank
 * @property int|null $hoko_current_rank
 * @property int|null $asari_current_rank
 * @property-read numeric-string|null $area_current_x_power
 * @property-write float|string|null $area_current_x_power
 * @property-read numeric-string|null $yagura_current_x_power
 * @property-write float|string|null $yagura_current_x_power
 * @property-read numeric-string|null $hoko_current_x_power
 * @property-write float|string|null $hoko_current_x_power
 * @property-read numeric-string|null $asari_current_x_power
 * @property-write float|string|null $asari_current_x_power
 * @property-read numeric-string|null $area_x_power_peak
 * @property-write float|string|null $area_x_power_peak
 * @property-read numeric-string|null $yagura_x_power_peak
 * @property-write float|string|null $yagura_x_power_peak
 * @property-read numeric-string|null $hoko_x_power_peak
 * @property-write float|string|null $hoko_x_power_peak
 * @property-read numeric-string|null $asari_x_power_peak
 * @property-write float|string|null $asari_x_power_peak
 *
 * @property User $user
 */
final class UserStat2 extends ActiveRecord
{
    use UserStat2JsonTrait;
    use UserStat2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'user_stat2';
    }

    #[Override]
    public function behaviors(): array
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'attributes' => [
                    'beforeInsert' => ['updated_at'],
                    'beforeUpdate' => ['updated_at'],
                ],
            ],
        ];
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['area_current_rank', 'yagura_current_rank', 'hoko_current_rank', 'asari_current_rank', 'area_current_x_power', 'yagura_current_x_power', 'hoko_current_x_power', 'asari_current_x_power', 'area_x_power_peak', 'yagura_x_power_peak', 'hoko_x_power_peak', 'asari_x_power_peak'], 'default', 'value' => null],
            [['battles', 'have_win_lose', 'win_battles', 'have_kill_death', 'kill', 'death', 'have_kill_death_time', 'kill_with_time', 'death_with_time', 'total_seconds', 'turf_battles', 'turf_have_win_lose', 'turf_win_battles', 'turf_have_kill_death', 'turf_kill', 'turf_death', 'turf_have_inked', 'turf_total_inked', 'turf_max_inked', 'gachi_battles', 'gachi_have_win_lose', 'gachi_win_battles', 'gachi_have_kill_death', 'gachi_kill', 'gachi_death', 'gachi_kill_death_time', 'gachi_kill_with_time', 'gachi_death_with_time', 'gachi_total_seconds', 'area_rank_peak', 'yagura_rank_peak', 'hoko_rank_peak', 'asari_rank_peak'], 'default', 'value' => 0],
            [['user_id'], 'required'],
            [['user_id', 'battles', 'have_win_lose', 'win_battles', 'have_kill_death', 'kill', 'death', 'have_kill_death_time', 'kill_with_time', 'death_with_time', 'total_seconds', 'turf_battles', 'turf_have_win_lose', 'turf_win_battles', 'turf_have_kill_death', 'turf_kill', 'turf_death', 'turf_have_inked', 'turf_total_inked', 'turf_max_inked', 'gachi_battles', 'gachi_have_win_lose', 'gachi_win_battles', 'gachi_have_kill_death', 'gachi_kill', 'gachi_death', 'gachi_kill_death_time', 'gachi_kill_with_time', 'gachi_death_with_time', 'gachi_total_seconds', 'area_rank_peak', 'yagura_rank_peak', 'hoko_rank_peak', 'asari_rank_peak', 'area_current_rank', 'yagura_current_rank', 'hoko_current_rank', 'asari_current_rank'], 'default', 'value' => null],
            [['user_id', 'battles', 'have_win_lose', 'win_battles', 'have_kill_death', 'kill', 'death', 'have_kill_death_time', 'kill_with_time', 'death_with_time', 'total_seconds', 'turf_battles', 'turf_have_win_lose', 'turf_win_battles', 'turf_have_kill_death', 'turf_kill', 'turf_death', 'turf_have_inked', 'turf_total_inked', 'turf_max_inked', 'gachi_battles', 'gachi_have_win_lose', 'gachi_win_battles', 'gachi_have_kill_death', 'gachi_kill', 'gachi_death', 'gachi_kill_death_time', 'gachi_kill_with_time', 'gachi_death_with_time', 'gachi_total_seconds', 'area_rank_peak', 'yagura_rank_peak', 'hoko_rank_peak', 'asari_rank_peak', 'area_current_rank', 'yagura_current_rank', 'hoko_current_rank', 'asari_current_rank'], 'integer'],
            [['updated_at'], 'safe'],
            [['area_current_x_power', 'yagura_current_x_power', 'hoko_current_x_power', 'asari_current_x_power', 'area_x_power_peak', 'yagura_x_power_peak', 'hoko_x_power_peak', 'asari_x_power_peak'], 'number'],
            [['user_id'], 'unique'],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'battles' => 'Battles',
            'have_win_lose' => 'Have Win Lose',
            'win_battles' => 'Win Battles',
            'have_kill_death' => 'Have Kill Death',
            'kill' => 'Kill',
            'death' => 'Death',
            'have_kill_death_time' => 'Have Kill Death Time',
            'kill_with_time' => 'Kill With Time',
            'death_with_time' => 'Death With Time',
            'total_seconds' => 'Total Seconds',
            'turf_battles' => 'Turf Battles',
            'turf_have_win_lose' => 'Turf Have Win Lose',
            'turf_win_battles' => 'Turf Win Battles',
            'turf_have_kill_death' => 'Turf Have Kill Death',
            'turf_kill' => 'Turf Kill',
            'turf_death' => 'Turf Death',
            'turf_have_inked' => 'Turf Have Inked',
            'turf_total_inked' => 'Turf Total Inked',
            'turf_max_inked' => 'Turf Max Inked',
            'gachi_battles' => 'Gachi Battles',
            'gachi_have_win_lose' => 'Gachi Have Win Lose',
            'gachi_win_battles' => 'Gachi Win Battles',
            'gachi_have_kill_death' => 'Gachi Have Kill Death',
            'gachi_kill' => 'Gachi Kill',
            'gachi_death' => 'Gachi Death',
            'gachi_kill_death_time' => 'Gachi Kill Death Time',
            'gachi_kill_with_time' => 'Gachi Kill With Time',
            'gachi_death_with_time' => 'Gachi Death With Time',
            'gachi_total_seconds' => 'Gachi Total Seconds',
            'area_rank_peak' => 'Area Rank Peak',
            'yagura_rank_peak' => 'Yagura Rank Peak',
            'hoko_rank_peak' => 'Hoko Rank Peak',
            'updated_at' => 'Updated At',
            'asari_rank_peak' => 'Asari Rank Peak',
            'area_current_rank' => 'Area Current Rank',
            'yagura_current_rank' => 'Yagura Current Rank',
            'hoko_current_rank' => 'Hoko Current Rank',
            'asari_current_rank' => 'Asari Current Rank',
            'area_current_x_power' => 'Area Current X Power',
            'yagura_current_x_power' => 'Yagura Current X Power',
            'hoko_current_x_power' => 'Hoko Current X Power',
            'asari_current_x_power' => 'Asari Current X Power',
            'area_x_power_peak' => 'Area X Power Peak',
            'yagura_x_power_peak' => 'Yagura X Power Peak',
            'hoko_x_power_peak' => 'Hoko X Power Peak',
            'asari_x_power_peak' => 'Asari X Power Peak',
        ];
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
