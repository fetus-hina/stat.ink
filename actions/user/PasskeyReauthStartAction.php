<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Override;
use Webauthn\AuthenticatorSelectionCriteria;
use Yii;
use app\components\helpers\PasskeyChallengeStore;
use app\components\helpers\PasskeyResponse;
use app\components\helpers\WebAuthnHelper;
use app\enums\PasskeyPurpose;
use app\models\UserPasskey;
use yii\web\BadRequestHttpException;
use yii\web\ViewAction as BaseAction;

final class PasskeyReauthStartAction extends BaseAction
{
    /**
     * @return array<string, mixed>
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

        $credentialIds = UserPasskey::findRawCredentialIds((int)$ident->id);
        if ($credentialIds === []) {
            return PasskeyResponse::failure('no_passkey');
        }

        $challenge = WebAuthnHelper::generateChallenge();
        $options = WebAuthnHelper::requestOptions(
            rpId: WebAuthnHelper::getRpId(),
            challenge: $challenge,
            allowCredentialIds: $credentialIds,
            userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
        );

        PasskeyChallengeStore::issue(PasskeyPurpose::Reauth, $challenge, (int)$ident->id);

        return WebAuthnHelper::toJson($options);
    }
}
