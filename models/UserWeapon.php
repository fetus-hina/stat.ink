<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "user_weapon".
 *
 * @property int $user_id
 * @property int $weapon_id
 * @property int $count
 *
 * @property User $user
 * @property Weapon $weapon
 */
final class UserWeapon extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'user_weapon';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'weapon_id', 'count'], 'required'],
            [['user_id', 'weapon_id', 'count'], 'integer'],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'weapon_id' => 'Weapon ID',
            'count' => 'Count',
        ];
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * @return ActiveQuery<Weapon>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon::class, ['id' => 'weapon_id']);
    }
}
