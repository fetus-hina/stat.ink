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

/**
 * This is the model class for table "user_stat_eggstra_work3".
 *
 * @property int $user_id
 * @property int $schedule_id
 * @property int $golden_eggs
 *
 * @property SalmonSchedule3 $schedule
 * @property User $user
 */
final class UserStatEggstraWork3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'user_stat_eggstra_work3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'schedule_id', 'golden_eggs'], 'required'],
            [['user_id', 'schedule_id', 'golden_eggs'], 'default', 'value' => null],
            [['user_id', 'schedule_id', 'golden_eggs'], 'integer'],
            [['user_id', 'schedule_id'], 'unique', 'targetAttribute' => ['user_id', 'schedule_id']],
            [['schedule_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonSchedule3::class, 'targetAttribute' => ['schedule_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'schedule_id' => 'Schedule ID',
            'golden_eggs' => 'Golden Eggs',
        ];
    }

    /**
     * @return ActiveQuery<SalmonSchedule3>
     */
    public function getSchedule(): ActiveQuery
    {
        return $this->hasOne(SalmonSchedule3::class, ['id' => 'schedule_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
