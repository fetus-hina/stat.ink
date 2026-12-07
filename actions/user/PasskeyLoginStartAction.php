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
use app\components\helpers\WebAuthnHelper;
use app\enums\PasskeyPurpose;
use yii\web\BadRequestHttpException;
use yii\web\ViewAction as BaseAction;

final class PasskeyLoginStartAction extends BaseAction
{
    /**
     * @return array{publicKey: array<string, mixed>}
     */
    #[Override]
    public function run(): array
    {
        if (!Yii::$app->user->getIsGuest()) {
            throw new BadRequestHttpException('Already logged in');
        }

        $resp = Yii::$app->response;
        $resp->format = 'json';

        $challenge = WebAuthnHelper::generateChallenge();
        $options = WebAuthnHelper::requestOptions(
            rpId: WebAuthnHelper::getRpId(),
            challenge: $challenge,
            allowCredentialIds: [],
            userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_PREFERRED,
        );

        PasskeyChallengeStore::issue(PasskeyPurpose::Login, $challenge, null);

        return WebAuthnHelper::toJson($options);
    }
}
