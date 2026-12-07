<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use DateTime;
use Override;
use Yii;
use app\components\helpers\DateTimeHelper;
use app\models\RecoveryKeyDeleteForm;
use app\models\UserPasswordRecoveryKey;
use app\models\UserPasswordRecoveryKeyRevokeReason;
use yii\web\BadRequestHttpException;
use yii\web\Response;
use yii\web\ServerErrorHttpException;
use yii\web\ViewAction as BaseAction;

use function date;

final class RecoveryKeyDeleteAction extends BaseAction
{
    #[Override]
    public function run(): Response
    {
        if (($ident = Yii::$app->user->getIdentity()) === null) {
            throw new ServerErrorHttpException();
        }
        $req = Yii::$app->request;

        $form = RecoveryKeyDeleteForm::validateData([
            'id' => $req->post('id'),
        ]);
        if ($form->hasErrors()) {
            throw new BadRequestHttpException('Bad Request');
        }

        $model = UserPasswordRecoveryKey::findOne([
            'id' => (int)$form->id,
            'user_id' => $ident->id,
            'used_at' => null,
            'revoked_at' => null,
        ]);
        if ($model !== null) {
            $model->revoked_at = date(
                DateTime::ATOM,
                DateTimeHelper::requestTime(),
            );
            $model->revoked_reason = UserPasswordRecoveryKeyRevokeReason::REASON_USER_REQUEST;
            $model->save();
        }

        return $this->controller->redirect(['user/recovery-key']);
    }
}
