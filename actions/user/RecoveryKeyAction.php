<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Override;
use Yii;
use app\models\UserPasswordRecoveryKey;
use yii\web\ServerErrorHttpException;
use yii\web\ViewAction as BaseAction;

use const SORT_ASC;

final class RecoveryKeyAction extends BaseAction
{
    #[Override]
    public function run(): string
    {
        if (($ident = Yii::$app->user->getIdentity()) === null) {
            throw new ServerErrorHttpException();
        }

        $recoveryKeys = UserPasswordRecoveryKey::find()
            ->andWhere(['user_id' => $ident->id])
            ->andWhere(['used_at' => null, 'revoked_at' => null])
            ->orderBy(['created_at' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        $session = Yii::$app->session;
        return $this->controller->render('recovery-key', [
            'user' => $ident,
            'recoveryKeys' => $recoveryKeys,
            'justCreated' => $session->getFlash('justCreatedRecoveryKey'),
            'errorMessage' => $session->getFlash('recoveryKeyError'),
        ]);
    }
}
