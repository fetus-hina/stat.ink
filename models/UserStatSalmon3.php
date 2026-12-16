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
 * This is the model class for table "user_stat_salmon3".
 *
 * @property int $user_id
 * @property int $jobs
 * @property int $agg_jobs
 * @property int $clear_jobs
 * @property int $total_waves
 * @property int $clear_waves
 * @property int $king_appearances
 * @property int $king_defeated
 * @property int $golden_eggs
 * @property int $power_eggs
 * @property int $rescues
 * @property int $rescued
 * @property-read numeric-string|null $peak_danger_rate
 * @property-write float|string|null $peak_danger_rate
 * @property int|null $peak_title_id
 * @property int|null $peak_title_exp
 * @property int|null $boss_defeated
 *
 * @property SalmonTitle3|null $peakTitle
 * @property User $user
 */
final class UserStatSalmon3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'user_stat_salmon3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['peak_danger_rate', 'peak_title_id', 'peak_title_exp', 'boss_defeated'], 'default', 'value' => null],
            [['user_id', 'jobs', 'agg_jobs', 'clear_jobs', 'total_waves', 'clear_waves', 'king_appearances', 'king_defeated', 'golden_eggs', 'power_eggs', 'rescues', 'rescued'], 'required'],
            [['user_id', 'jobs', 'agg_jobs', 'clear_jobs', 'total_waves', 'clear_waves', 'king_appearances', 'king_defeated', 'golden_eggs', 'power_eggs', 'rescues', 'rescued', 'peak_title_id', 'peak_title_exp', 'boss_defeated'], 'default', 'value' => null],
            [['user_id', 'jobs', 'agg_jobs', 'clear_jobs', 'total_waves', 'clear_waves', 'king_appearances', 'king_defeated', 'golden_eggs', 'power_eggs', 'rescues', 'rescued', 'peak_title_id', 'peak_title_exp', 'boss_defeated'], 'integer'],
            [['peak_danger_rate'], 'number'],
            [['user_id'], 'unique'],
            [['peak_title_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonTitle3::class, 'targetAttribute' => ['peak_title_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'jobs' => 'Jobs',
            'agg_jobs' => 'Agg Jobs',
            'clear_jobs' => 'Clear Jobs',
            'total_waves' => 'Total Waves',
            'clear_waves' => 'Clear Waves',
            'king_appearances' => 'King Appearances',
            'king_defeated' => 'King Defeated',
            'golden_eggs' => 'Golden Eggs',
            'power_eggs' => 'Power Eggs',
            'rescues' => 'Rescues',
            'rescued' => 'Rescued',
            'peak_danger_rate' => 'Peak Danger Rate',
            'peak_title_id' => 'Peak Title ID',
            'peak_title_exp' => 'Peak Title Exp',
            'boss_defeated' => 'Boss Defeated',
        ];
    }

    /**
     * @return ActiveQuery<SalmonTitle3>
     */
    public function getPeakTitle(): ActiveQuery
    {
        return $this->hasOne(SalmonTitle3::class, ['id' => 'peak_title_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
