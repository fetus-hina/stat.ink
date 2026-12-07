<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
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
use stdClass;
use yii\web\BadRequestHttpException;
use yii\web\ServerErrorHttpException;
use yii\web\ViewAction as BaseAction;

final class PasskeyRegisterStartAction extends BaseAction
{
    #[Override]
    public function run(): stdClass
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

        $excludeCredentialIds = [];
        foreach (UserPasskey::find()->andWhere(['user_id' => $ident->id])->all() as $passkey) {
            $excludeCredentialIds[] = WebAuthnHelper::base64UrlDecode($passkey->credential_id);
        }

        $webAuthn = WebAuthnHelper::create();
        $createArgs = $webAuthn->getCreateArgs(
            userId: WebAuthnHelper::base64UrlDecode($passkeyUser->user_handle),
            userName: $ident->screen_name,
            userDisplayName: $ident->name,
            timeout: 60,
            requireResidentKey: 'required',
            requireUserVerification: 'required',
            excludeCredentialIds: $excludeCredentialIds,
        );

        PasskeyChallengeStore::issue(
            PasskeyPurpose::Register,
            $webAuthn->getChallenge()->getBinaryString(),
            (int)$ident->id,
        );

        return $createArgs;
    }
}
