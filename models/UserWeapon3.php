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
 * This is the model class for table "user_weapon3".
 *
 * @property int $user_id
 * @property int $weapon_id
 * @property int $battles
 * @property-read string $last_used_at
 * @property-write string|ExpressionInterface $last_used_at
 *
 * @property User $user
 * @property Weapon3 $weapon
 */
final class UserWeapon3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'user_weapon3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'weapon_id', 'battles', 'last_used_at'], 'required'],
            [['user_id', 'weapon_id', 'battles'], 'default', 'value' => null],
            [['user_id', 'weapon_id', 'battles'], 'integer'],
            [['last_used_at'], 'safe'],
            [['user_id', 'battles', 'last_used_at', 'weapon_id'], 'unique', 'targetAttribute' => ['user_id', 'battles', 'last_used_at', 'weapon_id']],
            [['user_id', 'weapon_id'], 'unique', 'targetAttribute' => ['user_id', 'weapon_id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon3::class, 'targetAttribute' => ['weapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'weapon_id' => 'Weapon ID',
            'battles' => 'Battles',
            'last_used_at' => 'Last Used At',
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
     * @return ActiveQuery<Weapon3>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon3::class, ['id' => 'weapon_id']);
    }
}
