<?php

/**
 * @copyright Copyright (C) 2016-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use League\OAuth1\Client\Credentials\TemporaryCredentials;
use League\OAuth1\Client\Server\Twitter as TwitterServer;
use Override;
use RuntimeException;
use Throwable;
use Yii;
use app\actions\user\traits\UpdateLoginFailureTrait;
use app\components\helpers\AppParams;
use app\components\helpers\TwitterV2User;
use app\components\helpers\TypeHelper;
use app\components\helpers\db\DeleteResult;
use app\enums\HttpStatus;
use app\models\LoginWithTwitter;
use yii\base\Action;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\BadRequestHttpException;
use yii\web\Response;
use yii\web\ServerErrorHttpException;

use function is_array;
use function is_string;

final class UpdateLoginWithTwitterAction extends Action
{
    use UpdateLoginFailureTrait;

    private const string SESSION_KEY_TEMP_CREDS = 'oauth1tempcreds.twitter.update';

    #[Override]
    public function init(): void
    {
        if (!AppParams::twitter()->enabled) {
            throw new BadRequestHttpException();
        }
    }

    public function run(): Response
    {
        $request = Yii::$app->request;
        $response = Yii::$app->response;
        $session = Yii::$app->session;
        $twitter = $this->createServer();

        try {
            if (!TypeHelper::isBlank($request->get('denied'))) {
                $session->remove(self::SESSION_KEY_TEMP_CREDS);
                return $response->redirect(Url::to(['user/profile'], true), HttpStatus::SeeOther->value);
            } elseif (!TypeHelper::isBlank($request->get('oauth_token'))) {
                $tempCreds = $this->restoreTemporaryCredentials($session->get(self::SESSION_KEY_TEMP_CREDS));
                $session->remove(self::SESSION_KEY_TEMP_CREDS);
                if ($tempCreds === null) {
                    throw new BadRequestHttpException('Missing OAuth temporary credentials.');
                }

                $tokenCredentials = $twitter->getTokenCredentials(
                    $tempCreds,
                    TypeHelper::stringOrNull($request->get('oauth_token')) ?? '',
                    TypeHelper::stringOrNull($request->get('oauth_verifier')) ?? '',
                );

                $twUser = TwitterV2User::fetch($twitter, $tokenCredentials);
                if ($twUser === null) {
                    throw new RuntimeException('Failed to fetch your information from Twitter');
                }
                if (($user = Yii::$app->user->identity) === null) {
                    throw new ServerErrorHttpException();
                }

                $transaction = Yii::$app->db->beginTransaction();
                try {
                    $info = $user->loginWithTwitter;
                    if ($info !== null && !DeleteResult::isDeleted($info->delete())) {
                        return self::failToUpdateLogin(
                            $transaction,
                            $session,
                            $response,
                            'Could not delete the current Twitter link',
                        );
                    }

                    $dupInfo = LoginWithTwitter::findOne(['twitter_id' => $twUser['id']]);
                    if ($dupInfo !== null) {
                        Yii::$app->session->addFlash(
                            'danger',
                            Yii::t('app-user', 'This twitter account has already been integrated with another user.'),
                        );
                        $transaction->rollBack();
                        return $response->redirect(Url::to(['user/profile'], true), HttpStatus::SeeOther->value);
                    }

                    $info = Yii::createObject([
                        'class' => LoginWithTwitter::class,
                        'user_id' => $user->id,
                        'twitter_id' => $twUser['id'],
                        'screen_name' => $twUser['username'],
                        'name' => $twUser['name'],
                    ]);
                    if (!$info->save()) {
                        return self::failToUpdateLogin(
                            $transaction,
                            $session,
                            $response,
                            'Could not save the Twitter link: ' . Json::encode($info->getErrors()),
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
            } else {
                $tempCreds = $twitter->getTemporaryCredentials();
                $session->set(self::SESSION_KEY_TEMP_CREDS, [
                    'identifier' => $tempCreds->getIdentifier(),
                    'secret' => $tempCreds->getSecret(),
                ]);
                $url = $twitter->getAuthorizationUrl($tempCreds);
                return $response->redirect($url, HttpStatus::SeeOther->value);
            }
        } catch (Throwable $e) {
            throw $e;
        }
    }

    private function createServer(): TwitterServer
    {
        return new TwitterServer([
            'identifier' => AppParams::twitter()->clientId,
            'secret' => AppParams::twitter()->clientSecret,
            'callback_uri' => Url::to(['user/update-login-with-twitter'], true),
        ]);
    }

    private function restoreTemporaryCredentials(mixed $stored): ?TemporaryCredentials
    {
        $identifier = is_array($stored) ? ($stored['identifier'] ?? null) : null;
        $secret = is_array($stored) ? ($stored['secret'] ?? null) : null;
        if (!is_string($identifier) || !is_string($secret)) {
            return null;
        }
        $tempCreds = new TemporaryCredentials();
        $tempCreds->setIdentifier($identifier);
        $tempCreds->setSecret($secret);
        return $tempCreds;
    }
}
