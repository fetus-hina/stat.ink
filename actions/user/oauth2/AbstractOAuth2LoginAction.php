<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user\oauth2;

use League\OAuth2\Client\Provider\AbstractProvider;
use League\OAuth2\Client\Token\AccessToken;
use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\enums\HttpStatus;
use app\models\OAuth2LoginLinkInterface;
use yii\base\Action;
use yii\helpers\Url;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\Response;
use yii\web\ServerErrorHttpException;

use function is_int;
use function is_string;

abstract class AbstractOAuth2LoginAction extends Action
{
    abstract protected function isProviderEnabled(): bool;

    abstract protected function createProvider(): AbstractProvider;

    abstract protected function getSessionKeyState(): string;

    /**
     * Extra options passed to AbstractProvider::getAuthorizationUrl(),
     * e.g. ['scope' => ['identify', 'email']]. Return [] to use provider defaults.
     *
     * @return array<string, mixed>
     */
    abstract protected function getAuthorizationOptions(): array;

    /**
     * Locate the LoginWithXxx record for the given
     * external account id. Returning null means "no user is associated".
     */
    abstract protected function findExistingLink(int|string $externalId): ?OAuth2LoginLinkInterface;

    abstract protected function getNoUserFoundMessage(): string;

    #[Override]
    public function init(): void
    {
        if (!$this->isProviderEnabled()) {
            throw new BadRequestHttpException();
        }
    }

    public function run(): Response
    {
        $request = Yii::$app->request;
        $response = Yii::$app->response;
        $session = Yii::$app->session;
        $provider = $this->createProvider();
        $sessionKey = $this->getSessionKeyState();

        if (!TypeHelper::isBlank($request->get('error'))) {
            $session->remove($sessionKey);
            return $response->redirect(Url::to(['user/login'], true), HttpStatus::SeeOther->value);
        }

        $code = TypeHelper::stringOrNull($request->get('code')) ?? '';
        if ($code !== '') {
            $expectedState = TypeHelper::stringOrNull($session->get($sessionKey)) ?? '';
            $session->remove($sessionKey);
            $actualState = TypeHelper::stringOrNull($request->get('state')) ?? '';
            if ($expectedState === '' || $actualState !== $expectedState) {
                throw new BadRequestHttpException('Invalid state parameter.');
            }

            $token = TypeHelper::instanceOf(
                $provider->getAccessToken('authorization_code', [
                    'code' => $code,
                ]),
                AccessToken::class,
            );
            $resourceOwner = $provider->getResourceOwner($token);
            $externalId = $resourceOwner->getId();
            if (is_int($externalId) || (is_string($externalId) && $externalId !== '')) {
                $info = $this->findExistingLink($externalId);
                if ($info !== null && $info->login()) {
                    if (($user = Yii::$app->user->identity) === null) {
                        throw new ServerErrorHttpException();
                    }

                    return TypeHelper::instanceOf($this->controller, Controller::class)->goBack(
                        ['show-user/profile',
                            'screen_name' => $user->screen_name,
                        ],
                    );
                }
            }

            $session->addFlash('danger', $this->getNoUserFoundMessage());
            return $response->redirect(Url::to(['user/login'], true), HttpStatus::SeeOther->value);
        }

        $url = $provider->getAuthorizationUrl($this->getAuthorizationOptions());
        $session->set($sessionKey, $provider->getState());
        return $response->redirect($url, HttpStatus::SeeOther->value);
    }
}
