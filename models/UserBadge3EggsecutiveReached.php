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
 * This is the model class for table "user_badge3_eggsecutive_reached".
 *
 * @property int $user_id
 * @property int $stage_id
 * @property int $reached
 *
 * @property SalmonMap3 $stage
 * @property User $user
 */
final class UserBadge3EggsecutiveReached extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'user_badge3_eggsecutive_reached';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'stage_id', 'reached'], 'required'],
            [['user_id', 'stage_id', 'reached'], 'default', 'value' => null],
            [['user_id', 'stage_id', 'reached'], 'integer'],
            [['user_id', 'stage_id'], 'unique', 'targetAttribute' => ['user_id', 'stage_id']],
            [['stage_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonMap3::class, 'targetAttribute' => ['stage_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'stage_id' => 'Stage ID',
            'reached' => 'Reached',
        ];
    }

    /**
     * @return ActiveQuery<SalmonMap3>
     */
    public function getStage(): ActiveQuery
    {
        return $this->hasOne(SalmonMap3::class, ['id' => 'stage_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
