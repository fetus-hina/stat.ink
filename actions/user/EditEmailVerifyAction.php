<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Override;
use Yii;
use app\components\helpers\AddressUpdatedEmailSender;
use app\components\helpers\TypeHelper;
use app\models\EmailVerifyForm;
use app\models\Language;
use yii\web\BadRequestHttpException;
use yii\web\ServerErrorHttpException;
use yii\web\ViewAction;

use function is_array;
use function time;

final class EditEmailVerifyAction extends ViewAction
{
    #[Override]
    public function run(): ?string
    {
        $request = Yii::$app->request;
        $form = Yii::createObject(EmailVerifyForm::class);
        $params = $request->bodyParams;
        $form->load(is_array($params) ? $params : []);
        $realEmail = $form->realEmail;
        if (TypeHelper::isBlank($realEmail)) {
            throw new BadRequestHttpException('Bad request');
        }

        $session = Yii::$app->session->get(EmailVerifyForm::SESSION_KEY);
        $verifyCodeInfo = is_array($session) ? ($session[$realEmail] ?? null) : null;
        if (!is_array($verifyCodeInfo)) {
            throw new BadRequestHttpException('Bad request');
        }

        $time = TypeHelper::intOrNull($verifyCodeInfo['time'] ?? null);
        $code = TypeHelper::stringOrNull($verifyCodeInfo['code'] ?? null);
        if ($time === null || $code === null || time() - $time > 3600) {
            throw new BadRequestHttpException('Bad request');
        }
        $form->validVerifyCode = $code;

        if ($form->validate()) {
            if (($user = Yii::$app->user->identity) === null) {
                throw new ServerErrorHttpException();
            }
            $oldEmail = null;
            $oldEmailLang = null;
            if (!TypeHelper::isBlank($user->email)) {
                $oldEmail = $user->email;
                $oldEmailLang = $user->emailLang;
            }

            $newEmailLang = Language::findOne(['lang' => Yii::$app->getLocale()]);
            $user->email = $realEmail;
            $user->email_lang_id = $newEmailLang?->id;
            if (!$user->save(true, ['email', 'email_lang_id'])) {
                throw new ServerErrorHttpException('Could not update the email address');
            }

            // A verification code can be used only once
            unset($session[$realEmail]);
            Yii::$app->session->set(EmailVerifyForm::SESSION_KEY, $session);

            AddressUpdatedEmailSender::sendAddressUpdatedEmail(
                $oldEmail,
                $realEmail,
                $user,
                $oldEmailLang ?? $newEmailLang,
            );
            $this->controller->redirect(['user/profile']);
            return null;
        }

        return $this->controller->render('edit-email-verify', [
            'form' => $form,
        ]);
    }
}
