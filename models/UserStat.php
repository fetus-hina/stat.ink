<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\UserStatJsonTrait;
use app\models\traits\UserStatTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "user_stat".
 *
 * @property int $user_id
 * @property int $battle_count
 * @property-read numeric-string|null $wp
 * @property-write float|string|null $wp
 * @property-read numeric-string|null $wp_short
 * @property-write float|string|null $wp_short
 * @property int $total_kill
 * @property int $total_death
 * @property int $nawabari_count
 * @property-read numeric-string|null $nawabari_wp
 * @property-write float|string|null $nawabari_wp
 * @property int $nawabari_kill
 * @property int $nawabari_death
 * @property int $gachi_count
 * @property-read numeric-string|null $gachi_wp
 * @property-write float|string|null $gachi_wp
 * @property int $gachi_kill
 * @property int $gachi_death
 * @property int $total_kd_battle_count
 * @property int $nawabari_inked
 * @property int $nawabari_inked_max
 * @property int $nawabari_inked_battle
 * @property int $gachi_kd_battle
 * @property int $gachi_kill2
 * @property int $gachi_death2
 * @property int $gachi_total_time
 * @property int $gachi_rank_peak
 *
 * @property User $user
 */
final class UserStat extends ActiveRecord
{
    use UserStatJsonTrait;
    use UserStatTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'user_stat';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['wp', 'wp_short', 'nawabari_wp', 'gachi_wp'], 'default', 'value' => null],
            [['battle_count', 'total_kill', 'total_death', 'nawabari_count', 'nawabari_kill', 'nawabari_death', 'gachi_count', 'gachi_kill', 'gachi_death', 'total_kd_battle_count', 'nawabari_inked', 'nawabari_inked_max', 'nawabari_inked_battle', 'gachi_kd_battle', 'gachi_kill2', 'gachi_death2', 'gachi_total_time', 'gachi_rank_peak'], 'default', 'value' => 0],
            [['user_id'], 'required'],
            [['user_id', 'battle_count', 'total_kill', 'total_death', 'nawabari_count', 'nawabari_kill', 'nawabari_death', 'gachi_count', 'gachi_kill', 'gachi_death', 'total_kd_battle_count', 'nawabari_inked', 'nawabari_inked_max', 'nawabari_inked_battle', 'gachi_kd_battle', 'gachi_kill2', 'gachi_death2', 'gachi_total_time', 'gachi_rank_peak'], 'default', 'value' => null],
            [['user_id', 'battle_count', 'total_kill', 'total_death', 'nawabari_count', 'nawabari_kill', 'nawabari_death', 'gachi_count', 'gachi_kill', 'gachi_death', 'total_kd_battle_count', 'nawabari_inked', 'nawabari_inked_max', 'nawabari_inked_battle', 'gachi_kd_battle', 'gachi_kill2', 'gachi_death2', 'gachi_total_time', 'gachi_rank_peak'], 'integer'],
            [['wp', 'wp_short', 'nawabari_wp', 'gachi_wp'], 'number'],
            [['user_id'], 'unique'],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'battle_count' => 'Battle Count',
            'wp' => 'Wp',
            'wp_short' => 'Wp Short',
            'total_kill' => 'Total Kill',
            'total_death' => 'Total Death',
            'nawabari_count' => 'Nawabari Count',
            'nawabari_wp' => 'Nawabari Wp',
            'nawabari_kill' => 'Nawabari Kill',
            'nawabari_death' => 'Nawabari Death',
            'gachi_count' => 'Gachi Count',
            'gachi_wp' => 'Gachi Wp',
            'gachi_kill' => 'Gachi Kill',
            'gachi_death' => 'Gachi Death',
            'total_kd_battle_count' => 'Total Kd Battle Count',
            'nawabari_inked' => 'Nawabari Inked',
            'nawabari_inked_max' => 'Nawabari Inked Max',
            'nawabari_inked_battle' => 'Nawabari Inked Battle',
            'gachi_kd_battle' => 'Gachi Kd Battle',
            'gachi_kill2' => 'Gachi Kill2',
            'gachi_death2' => 'Gachi Death2',
            'gachi_total_time' => 'Gachi Total Time',
            'gachi_rank_peak' => 'Gachi Rank Peak',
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
