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
 * This is the model class for table "user_badge3_king_salmonid".
 *
 * @property int $user_id
 * @property int $king_id
 * @property int $count
 *
 * @property SalmonKing3 $king
 * @property User $user
 */
final class UserBadge3KingSalmonid extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'user_badge3_king_salmonid';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'king_id', 'count'], 'required'],
            [['user_id', 'king_id', 'count'], 'default', 'value' => null],
            [['user_id', 'king_id', 'count'], 'integer'],
            [['user_id', 'king_id'], 'unique', 'targetAttribute' => ['user_id', 'king_id']],
            [['king_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonKing3::class, 'targetAttribute' => ['king_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'king_id' => 'King ID',
            'count' => 'Count',
        ];
    }

    /**
     * @return ActiveQuery<SalmonKing3>
     */
    public function getKing(): ActiveQuery
    {
        return $this->hasOne(SalmonKing3::class, ['id' => 'king_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
