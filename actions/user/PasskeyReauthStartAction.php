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
use app\components\helpers\PasskeyResponse;
use app\components\helpers\WebAuthnHelper;
use app\enums\PasskeyPurpose;
use app\models\UserPasskey;
use stdClass;
use yii\helpers\ArrayHelper;
use yii\web\BadRequestHttpException;
use yii\web\ViewAction as BaseAction;

use function array_map;

final class PasskeyReauthStartAction extends BaseAction
{
    /**
     * @return array<string, mixed>|stdClass
     */
    #[Override]
    public function run(): array|stdClass
    {
        $ident = Yii::$app->user->getIdentity();
        if ($ident === null) {
            throw new BadRequestHttpException('Bad Request');
        }

        $resp = Yii::$app->response;
        $resp->format = 'json';

        $credentialIds = array_map(
            static fn (string $id): string => WebAuthnHelper::base64UrlDecode($id),
            ArrayHelper::getColumn(
                UserPasskey::find()->andWhere(['user_id' => $ident->id])->all(),
                'credential_id',
            ),
        );
        if ($credentialIds === []) {
            return PasskeyResponse::failure('no_passkey');
        }

        $webAuthn = WebAuthnHelper::create();
        $args = $webAuthn->getGetArgs(
            credentialIds: $credentialIds,
            timeout: 60,
            requireUserVerification: 'required',
        );

        PasskeyChallengeStore::issue(
            PasskeyPurpose::Reauth,
            $webAuthn->getChallenge()->getBinaryString(),
            (int)$ident->id,
        );

        return $args;
    }
}
