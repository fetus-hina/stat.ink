<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\behaviors\TimestampBehavior;
use app\models\traits\PasskeyChallengeTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "passkey_challenge".
 *
 * @property string $token
 * @property string $purpose
 * @property int|null $user_id
 * @property string $challenge
 * @property array<mixed>|null $payload
 * @property-read string $expires_at
 * @property-write string|ExpressionInterface $expires_at
 * @property-read string $created_at
 * @property-write string|ExpressionInterface $created_at
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 *
 * @property User|null $user
 */
final class PasskeyChallenge extends ActiveRecord
{
    use PasskeyChallengeTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'passkey_challenge';
    }

    #[Override]
    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
        ];
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'payload'], 'default', 'value' => null],
            [['token', 'purpose', 'challenge', 'expires_at'], 'required'],
            [['token', 'purpose', 'challenge'], 'string'],
            [['user_id'], 'default', 'value' => null],
            [['user_id'], 'integer'],
            [['payload', 'expires_at', 'created_at', 'updated_at'], 'safe'],
            [['token'], 'unique'],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            ...$this->purposeRules(),
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'token' => 'Token',
            'purpose' => 'Purpose',
            'user_id' => 'User ID',
            'challenge' => 'Challenge',
            'payload' => 'Payload',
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
}
