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
use app\components\helpers\PasskeyReauth;
use app\components\helpers\PasskeyResponse;
use app\components\helpers\WebAuthnHelper;
use app\enums\PasskeyPurpose;
use app\models\PasskeyAssertionForm;
use app\models\UserPasskey;
use app\models\UserPasskeyUser;
use yii\web\BadRequestHttpException;
use yii\web\ViewAction as BaseAction;

/**
 * Re-authenticates the logged-in user with one of their own passkeys
 *
 * On success, the session is marked as "recently re-authenticated" for a short
 * period. Sensitive actions check it with PasskeyReauth::consume().
 */
final class PasskeyReauthFinishAction extends BaseAction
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

        Yii::$app->session->remove(PasskeyReauth::SESSION_KEY_STATE);

        // The challenge is single-use; take it before anything can fail
        $challenge = PasskeyChallengeStore::take(PasskeyPurpose::Reauth, (int)$ident->id);
        if ($challenge === null) {
            return PasskeyResponse::failure('no_challenge');
        }

        $form = PasskeyAssertionForm::fromRequest(
            Yii::$app->request,
            PasskeyAssertionForm::SCENARIO_REAUTH,
        );
        if (!$form->validate()) {
            return PasskeyResponse::failure('invalid_params');
        }

        $passkey = UserPasskey::findOne([
            'credential_id' => $form->credential_id,
            'user_id' => $ident->id,
        ]);
        if ($passkey === null) {
            return PasskeyResponse::failure('unknown_credential');
        }

        $passkeyUser = UserPasskeyUser::findOne(['user_id' => $ident->id]);
        if ($passkeyUser === null) {
            return PasskeyResponse::failure('passkey_user_not_found');
        }

        $options = WebAuthnHelper::requestOptions(
            rpId: WebAuthnHelper::getRpId(),
            challenge: WebAuthnHelper::base64UrlDecode($challenge->challenge),
            allowCredentialIds: UserPasskey::findRawCredentialIds((int)$ident->id),
            userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
        );
        if (!$form->verify($passkey, $passkeyUser->user_handle, $options)) {
            return PasskeyResponse::failure((string)$form->errorCode);
        }

        PasskeyReauth::markVerified((int)$ident->id);

        return ['result' => true];
    }
}
