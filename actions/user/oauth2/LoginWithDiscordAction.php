<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user\oauth2;

use Override;
use Wohali\OAuth2\Client\Provider\Discord as DiscordProvider;
use Yii;
use app\components\helpers\AppParams;
use app\models\LoginWithDiscord;
use yii\helpers\Url;

final class LoginWithDiscordAction extends AbstractOAuth2LoginAction
{
    #[Override]
    protected function isProviderEnabled(): bool
    {
        return AppParams::discord()->enabled;
    }

    #[Override]
    protected function createProvider(): DiscordProvider
    {
        return new DiscordProvider([
            'clientId' => AppParams::discord()->clientId,
            'clientSecret' => AppParams::discord()->clientSecret,
            'redirectUri' => Url::to(['user/login-with-discord'], true),
        ]);
    }

    #[Override]
    protected function getSessionKeyState(): string
    {
        return 'oauth2state.discord';
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function getAuthorizationOptions(): array
    {
        return ['scope' => ['identify', 'email']];
    }

    #[Override]
    protected function findExistingLink(int|string $externalId): ?LoginWithDiscord
    {
        return LoginWithDiscord::findOne(['discord_id' => $externalId]);
    }

    #[Override]
    protected function getNoUserFoundMessage(): string
    {
        return Yii::t('app-user', 'There is no user associated with the specified Discord account.');
    }
}
