<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\filters\auth;

use Override;
use yii\filters\auth\AuthMethod;
use yii\web\IdentityInterface;

use function is_string;

final class RequestBodyAuth extends AuthMethod
{
    public string $tokenParam = 'access-token';

    #[Override]
    public function authenticate($user, $request, $response): ?IdentityInterface
    {
        $accessToken = $request->post($this->tokenParam);
        if (is_string($accessToken)) {
            $identity = $user->loginByAccessToken($accessToken, static::class);
            if ($identity !== null) {
                return $identity;
            }
        }
        if ($accessToken !== null) {
            $this->handleFailure($response);
        }
        return null;
    }
}
