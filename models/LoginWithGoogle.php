<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Expression;

use function headers_sent;

/**
 * This is the model class for table "login_with_google".
 *
 * @property int $user_id
 * @property string $google_id
 * @property string|null $email
 * @property string $name
 * @property string $created_at
 * @property string $updated_at
 *
 * @property User $user
 */
final class LoginWithGoogle extends ActiveRecord implements OAuth2LoginLinkInterface
{
    #[Override]
    public static function tableName(): string
    {
        return 'login_with_google';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function behaviors(): array
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'value' => new Expression('now()'),
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'google_id', 'email', 'name'], 'trim'],

            [['user_id', 'google_id', 'name'], 'required'],
            [['user_id'], 'integer'],
            [['google_id'], 'match', 'pattern' => '/^[a-zA-Z0-9_-]{1,64}$/'],
            [['email'], 'email'],
            [['name'], 'string'],
            [['google_id'], 'unique'],
            [['user_id'], 'exist', 'skipOnError' => true,
                'targetClass' => User::class,
                'targetAttribute' => ['user_id' => 'id'],
            ],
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
            'google_id' => 'Google ID',
            'email' => 'Email',
            'name' => 'Name',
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
    public function login(): bool
    {
        $user = $this->user;

        $appUser = Yii::$app->user;
        $appUser->on(\yii\web\User::EVENT_AFTER_LOGIN, static function ($event) use ($user): void {
            UserLoginHistory::login($user, LoginMethod::METHOD_GOOGLE);
            User::onLogin($user, LoginMethod::METHOD_GOOGLE);
        });

        if (!headers_sent()) {
            Yii::$app->session->regenerateID(true);
        }

        return $appUser->login($user, 0);
    }
}
