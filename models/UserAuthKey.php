<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\behaviors\TimestampBehavior;
use app\components\behaviors\UserAuthKeyBehavior;
use app\models\query\UserAuthKeyQuery;
use app\models\traits\UserAuthKeyTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "user_auth_key".
 *
 * @property int $id
 * @property int $user_id
 * @property string $auth_key_hint
 * @property string $auth_key_hash
 * @property-read string $expires_at
 * @property-write string|ExpressionInterface $expires_at
 * @property-read string $created_at
 * @property-write string|ExpressionInterface $created_at
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 *
 * @property User $user
 */
final class UserAuthKey extends ActiveRecord
{
    use UserAuthKeyTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'user_auth_key';
    }

    #[Override]
    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
            UserAuthKeyBehavior::class,
        ];
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'auth_key_hint', 'auth_key_hash', 'expires_at'], 'required'],
            [['user_id'], 'default', 'value' => null],
            [['user_id'], 'integer'],
            [['expires_at', 'created_at', 'updated_at'], 'safe'],
            [['auth_key_hint'], 'string', 'max' => 8],
            [['auth_key_hash'], 'string', 'max' => 255],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'auth_key_hint' => 'Auth Key Hint',
            'auth_key_hash' => 'Auth Key Hash',
            'expires_at' => 'Expires At',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    #[Override]
    public static function find(): UserAuthKeyQuery
    {
        return new UserAuthKeyQuery(self::class);
    }
}
