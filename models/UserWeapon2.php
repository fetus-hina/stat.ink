<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\query\UserWeapon2Query;
use app\models\traits\UserWeapon2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "user_weapon2".
 *
 * @property int $user_id
 * @property int $weapon_id
 * @property int $battles
 * @property-read string $last_used_at
 * @property-write string|ExpressionInterface $last_used_at
 *
 * @property User $user
 * @property Weapon2 $weapon
 */
final class UserWeapon2 extends ActiveRecord
{
    use UserWeapon2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'user_weapon2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'weapon_id', 'battles', 'last_used_at'], 'required'],
            [['user_id', 'weapon_id', 'battles'], 'default', 'value' => null],
            [['user_id', 'weapon_id', 'battles'], 'integer'],
            [['last_used_at'], 'safe'],
            [['user_id', 'weapon_id'], 'unique', 'targetAttribute' => ['user_id', 'weapon_id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon2::class, 'targetAttribute' => ['weapon_id' => 'id']],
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
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon2::class, ['id' => 'weapon_id']);
    }

    #[Override]
    public static function find(): UserWeapon2Query
    {
        return new UserWeapon2Query(self::class);
    }
}
