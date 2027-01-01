<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\behaviors\TimestampBehavior;
use app\models\traits\LoginLinkTrait;
use app\models\traits\LoginWithDiscordTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "login_with_discord".
 *
 * @property int $user_id
 * @property string $discord_id
 * @property string|null $email
 * @property string $name
 * @property-read string $created_at
 * @property-write string|ExpressionInterface $created_at
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 *
 * @property User $user
 */
final class LoginWithDiscord extends ActiveRecord implements OAuth2LoginLinkInterface
{
    use LoginLinkTrait;
    use LoginWithDiscordTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'login_with_discord';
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
            ...$this->trimRules(),
            [['email'], 'default', 'value' => null],
            [['user_id', 'discord_id', 'name'], 'required'],
            [['user_id'], 'default', 'value' => null],
            [['user_id'], 'integer'],
            [['email', 'name'], 'string'],
            [['created_at', 'updated_at'], 'safe'],
            [['discord_id'], 'string', 'max' => 32],
            [['discord_id'], 'unique'],
            [['user_id'], 'unique'],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            ...$this->formatRules(),
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'discord_id' => 'Discord ID',
            'email' => 'Email',
            'name' => 'Name',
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
