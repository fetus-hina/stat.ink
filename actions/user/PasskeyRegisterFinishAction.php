<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Override;
use Throwable;
use Yii;
use app\components\helpers\PasskeyChallengeStore;
use app\components\helpers\PasskeyResponse;
use app\components\helpers\UserNotifier;
use app\components\helpers\WebAuthnHelper;
use app\enums\PasskeyPurpose;
use app\models\PasskeyAttestationForm;
use app\models\UserPasskeyUser;
use yii\web\BadRequestHttpException;
use yii\web\ViewAction as BaseAction;

final class PasskeyRegisterFinishAction extends BaseAction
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

        // The challenge is single-use; take it before anything can fail
        $challenge = PasskeyChallengeStore::take(PasskeyPurpose::Register, (int)$ident->id);
        if ($challenge === null) {
            return PasskeyResponse::failure('no_challenge');
        }

        $form = PasskeyAttestationForm::fromRequest(Yii::$app->request);
        if (!$form->validate()) {
            return PasskeyResponse::failure('invalid_params');
        }

        $passkeyUser = UserPasskeyUser::findOne(['user_id' => $ident->id]);
        if ($passkeyUser === null) {
            return PasskeyResponse::failure('passkey_user_not_found');
        }

        $options = WebAuthnHelper::creationOptions(
            rpId: WebAuthnHelper::getRpId(),
            challenge: WebAuthnHelper::base64UrlDecode($challenge->challenge),
            userHandle: WebAuthnHelper::base64UrlDecode($passkeyUser->user_handle),
            userName: $ident->screen_name,
            userDisplayName: WebAuthnHelper::userDisplayName($ident->screen_name, $ident->name),
        );
        if (!$form->verify($options)) {
            return PasskeyResponse::failure((string)$form->errorCode);
        }

        try {
            $model = $form->buildPasskey((int)$ident->id);
            if (!$model->save()) {
                Yii::warning($model->getErrors(), __METHOD__);
                return PasskeyResponse::failure('save_failed');
            }
        } catch (Throwable $e) {
            Yii::error($e, __METHOD__);
            return PasskeyResponse::failure('exception');
        }

        UserNotifier::passkeyRegistered($ident, (string)$model->nickname);

        return [
            'result' => true,
            'id' => $model->id,
        ];
    }
}
