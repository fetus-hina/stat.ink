<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Override;
use RuntimeException;
use SensitiveParameter;
use Throwable;
use Yii;
use app\components\helpers\PasskeyReauth;
use app\components\helpers\TypeHelper;
use app\components\helpers\UserNotifier;
use app\models\PasswordForm;
use app\models\User;
use yii\web\Response;
use yii\web\ServerErrorHttpException;
use yii\web\ViewAction as BaseAction;

use function is_array;

final class EditPasswordAction extends BaseAction
{
    #[Override]
    public function run(): string|Response
    {
        $request = Yii::$app->request;
        if (($ident = Yii::$app->user->getIdentity()) === null) {
            throw new ServerErrorHttpException();
        }
        $hasPassword = $ident->hasPassword();
        $form = new PasswordForm();
        if (!$hasPassword) {
            $form->scenario = PasswordForm::SCENARIO_SET;
        }
        $form->screen_name = $ident->screen_name;
        if ($request->isPost) {
            $params = $request->bodyParams;
            $form->load(is_array($params) ? $params : []);
            $form->screen_name = $ident->screen_name;
            if ($form->validate() && !$hasPassword && !PasskeyReauth::consume((int)$ident->id)) {
                $form->addError(
                    'new_password',
                    Yii::t('app-passkey', 'Failed to verify with your passkey.'),
                );
            }
            if (!$form->hasErrors()) {
                if ($this->changePassword($ident, TypeHelper::string($form->new_password))) {
                    // Sent after the commit; a mail failure must not look like a failed change
                    UserNotifier::passwordChanged($ident);
                    return $this->controller->redirect([
                        'user/profile',
                        'recovery_keys_revoked' => 1,
                    ]);
                }

                $form->addError(
                    'new_password',
                    Yii::t('app-user', 'Could not change your password.'),
                );
            }
        }

        return $this->controller->render('edit-password', [
            'user' => $ident,
            'form' => $form,
            'hasPassword' => $hasPassword,
        ]);
    }

    private function changePassword(User $user, #[SensitiveParameter] string $newPassword): bool
    {
        try {
            Yii::$app->db->transaction(static function () use ($user, $newPassword): void {
                if (!$user->changePassword($newPassword)) {
                    throw new RuntimeException('Failed to change password');
                }
            });
            return true;
        } catch (Throwable $e) {
            Yii::error($e, __METHOD__);
            $user->refresh();
            return false;
        }
    }
}
