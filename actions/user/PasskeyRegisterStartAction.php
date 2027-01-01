<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Override;
use Yii;
use app\components\helpers\PasskeyChallengeStore;
use app\components\helpers\WebAuthnHelper;
use app\enums\PasskeyPurpose;
use app\models\UserPasskey;
use app\models\UserPasskeyUser;
use yii\web\BadRequestHttpException;
use yii\web\ServerErrorHttpException;
use yii\web\ViewAction as BaseAction;

final class PasskeyRegisterStartAction extends BaseAction
{
    /**
     * @return array{publicKey: array<string, mixed>}
     */
    #[Override]
    public function run(): array
    {
        $ident = Yii::$app->user->getIdentity();
        if ($ident === null) {
            throw new BadRequestHttpException('Bad Request');
        }

        $resp = Yii::$app->response;
        $resp->format = 'json';

        $passkeyUser = UserPasskeyUser::findOrCreate((int)$ident->id);
        if ($passkeyUser === null) {
            throw new ServerErrorHttpException('Failed to prepare passkey user');
        }

        $challenge = WebAuthnHelper::generateChallenge();
        $options = WebAuthnHelper::creationOptions(
            rpId: WebAuthnHelper::getRpId(),
            challenge: $challenge,
            userHandle: WebAuthnHelper::base64UrlDecode($passkeyUser->user_handle),
            userName: $ident->screen_name,
            userDisplayName: WebAuthnHelper::userDisplayName($ident->screen_name, $ident->name),
            excludeCredentialIds: UserPasskey::findRawCredentialIds((int)$ident->id),
        );

        PasskeyChallengeStore::issue(PasskeyPurpose::Register, $challenge, (int)$ident->id);

        return WebAuthnHelper::toJson($options);
    }
}
