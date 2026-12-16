<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use function headers_sent;
use function mb_substr;
use function sprintf;
use function trim;

/**
 * This is the model class for table "login_with_twitter".
 *
 * @property int $user_id
 * @property int $twitter_id
 * @property string $screen_name
 * @property string $name
 *
 * @property User $user
 */
final class LoginWithTwitter extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'login_with_twitter';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'twitter_id', 'screen_name', 'name'], 'trim'],
            [['name'], 'filter',
                'filter' => function (mixed $value): string {
                    $value = trim(mb_substr(TypeHelper::stringOrEmpty($value), 0, 32, 'UTF-8'));
                    return $value === ''
                        ? sprintf('@%s', $this->screen_name)
                        : $value;
                },
            ],

            [['user_id', 'twitter_id', 'screen_name', 'name'], 'required'],
            [['user_id'], 'integer'],
            [['twitter_id'], 'match', 'pattern' => '/^[0-9]+$/'],
            [['screen_name'], 'match', 'pattern' => '/^[a-zA-Z0-9_]{1,15}$/'],
            [['name'], 'string', 'max' => 32],
            [['twitter_id'], 'unique'],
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
            'twitter_id' => 'Twitter ID',
            'screen_name' => 'Screen Name',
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

    public function login(): bool
    {
        $user = $this->user;

        $appUser = Yii::$app->user;
        $appUser->on(\yii\web\User::EVENT_AFTER_LOGIN, static function ($event) use ($user): void {
            UserLoginHistory::login($user, LoginMethod::METHOD_TWITTER);
            User::onLogin($user, LoginMethod::METHOD_TWITTER);
        });

        if (!headers_sent()) {
            Yii::$app->session->regenerateID(true);
        }

        return $appUser->login($user, 0);
    }
}
