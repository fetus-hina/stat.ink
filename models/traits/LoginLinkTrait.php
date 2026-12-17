<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\Implement;
use app\attributes\InjectTo;
use app\models\LoginMethod;
use app\models\LoginWithDiscord;
use app\models\LoginWithGoogle;
use app\models\LoginWithTwitter;
use app\models\OAuth2LoginLinkInterface;
use app\models\User;
use app\models\UserLoginHistory;
use yii\web\User as WebUser;

use function headers_sent;

/**
 * Logs in the user linked to an account of another service
 */
#[InjectTo([LoginWithDiscord::class, LoginWithGoogle::class, LoginWithTwitter::class])]
#[Implement([OAuth2LoginLinkInterface::class])]
trait LoginLinkTrait
{
    public function login(): bool
    {
        $user = $this->user;
        $method = match (self::class) {
            LoginWithDiscord::class => LoginMethod::METHOD_DISCORD,
            LoginWithGoogle::class => LoginMethod::METHOD_GOOGLE,
            LoginWithTwitter::class => LoginMethod::METHOD_TWITTER,
        };

        $appUser = Yii::$app->user;
        $appUser->on(WebUser::EVENT_AFTER_LOGIN, static function () use ($user, $method): void {
            UserLoginHistory::login($user, $method);
            User::onLogin($user, $method);
        });

        if (!headers_sent()) {
            Yii::$app->session->regenerateID(true);
        }

        return $appUser->login($user, 0);
    }
}
