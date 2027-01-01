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
use RuntimeException;
use Throwable;
use Yii;
use app\actions\user\traits\UpdateLoginFailureTrait;
use app\components\helpers\TypeHelper;
use app\components\helpers\db\DeleteResult;
use app\enums\HttpStatus;
use app\models\User;
use yii\base\Action;
use yii\db\ActiveRecord;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\BadRequestHttpException;
use yii\web\Response;
use yii\web\ServerErrorHttpException;

use function is_int;
use function is_string;

abstract class AbstractOAuth2UpdateLoginAction extends Action
{
    use UpdateLoginFailureTrait;

    abstract protected function isProviderEnabled(): bool;

    abstract protected function createProvider(): AbstractProvider;

    abstract protected function getSessionKeyState(): string;

    /**
     * Extra options passed to AbstractProvider::getAuthorizationUrl().
     *
     * @return array<string, mixed>
     */
    abstract protected function getAuthorizationOptions(): array;

    /**
     * Return the currently linked LoginWithXxx for $user, or null. Typically the relation
     * getter (e.g. $user->loginWithGoogle).
     */
    abstract protected function getCurrentUserLink(User $user): ?ActiveRecord;

    /**
     * Return a LoginWithXxx already linked to ANY user by the given external id, or null.
     * Used to detect that the account is already taken.
     */
    abstract protected function findDuplicateLink(int|string $externalId): ?ActiveRecord;

    /**
     * Build (but do not save) a new LoginWithXxx for $user using $userData (the raw
     * resource owner response) and the resolved $externalId.
     *
     * @param array<mixed> $userData
     */
    abstract protected function createNewLink(
        User $user,
        int|string $externalId,
        array $userData,
    ): ActiveRecord;

    abstract protected function getAlreadyIntegratedMessage(): string;

    abstract protected function getFailedToFetchMessage(): string;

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
            return $response->redirect(Url::to(['user/profile'], true), HttpStatus::SeeOther->value);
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
            if (!is_int($externalId) && (!is_string($externalId) || $externalId === '')) {
                throw new RuntimeException($this->getFailedToFetchMessage());
            }
            $userData = $resourceOwner->toArray();
            if (($user = Yii::$app->user->identity) === null) {
                throw new ServerErrorHttpException();
            }

            $transaction = Yii::$app->db->beginTransaction();
            try {
                $existing = $this->getCurrentUserLink($user);
                if ($existing !== null && !DeleteResult::isDeleted($existing->delete())) {
                    return self::failToUpdateLogin(
                        $transaction,
                        $session,
                        $response,
                        'Could not delete the current login link',
                    );
                }

                $duplicate = $this->findDuplicateLink($externalId);
                if ($duplicate !== null) {
                    $session->addFlash('danger', $this->getAlreadyIntegratedMessage());
                    $transaction->rollBack();
                    return $response->redirect(Url::to(['user/profile'], true), HttpStatus::SeeOther->value);
                }

                $newLink = $this->createNewLink($user, $externalId, $userData);
                if (!$newLink->save()) {
                    return self::failToUpdateLogin(
                        $transaction,
                        $session,
                        $response,
                        'Could not save the login link: ' . Json::encode($newLink->getErrors()),
                    );
                }
                $transaction->commit();
                return $response->redirect(Url::to(['user/profile'], true), HttpStatus::SeeOther->value);
            } catch (Throwable $e) {
                return self::failToUpdateLogin(
                    $transaction,
                    $session,
                    $response,
                    $e,
                );
            }
        }

        $url = $provider->getAuthorizationUrl($this->getAuthorizationOptions());
        $session->set($sessionKey, $provider->getState());
        return $response->redirect($url, HttpStatus::SeeOther->value);
    }
}
