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
 * This is the model class for table "user_badge3_special".
 *
 * @property int $user_id
 * @property int $special_id
 * @property int $count
 *
 * @property Special3 $special
 * @property User $user
 */
final class UserBadge3Special extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'user_badge3_special';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'special_id', 'count'], 'required'],
            [['user_id', 'special_id', 'count'], 'default', 'value' => null],
            [['user_id', 'special_id', 'count'], 'integer'],
            [['user_id', 'special_id'], 'unique', 'targetAttribute' => ['user_id', 'special_id']],
            [['special_id'], 'exist', 'skipOnError' => true, 'targetClass' => Special3::class, 'targetAttribute' => ['special_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'special_id' => 'Special ID',
            'count' => 'Count',
        ];
    }

    /**
     * @return ActiveQuery<Special3>
     */
    public function getSpecial(): ActiveQuery
    {
        return $this->hasOne(Special3::class, ['id' => 'special_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
