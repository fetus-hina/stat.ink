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

class EditEmailVerifyAction extends ViewAction
{
    #[Override]
    public function run(): string
    {
        $request = Yii::$app->request;
        $form = Yii::createObject(EmailVerifyForm::class);
        $params = $request->bodyParams;
        $form->load(is_array($params) ? $params : []);
        if (!$realEmail = $form->realEmail) {
            throw new BadRequestHttpException('Bad request');
        }

        // Written by EditEmailAction: [email => ['code' => string, 'time' => int]]
        $session = Yii::$app->session->get('email-verify');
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
            if (!$user = Yii::$app->user->identity) {
                throw new ServerErrorHttpException();
            }
            $oldEmail = null;
            $oldEmailLang = null;
            if ($user->email) {
                $oldEmail = $user->email;
                $oldEmailLang = $user->emailLang;
            }

            $newEmailLang = Language::findOne(['lang' => Yii::$app->getLocale()]);
            $user->email = $realEmail;
            $user->email_lang_id = $newEmailLang?->id;
            $user->save();

            AddressUpdatedEmailSender::sendAddressUpdatedEmail(
                $oldEmail,
                $realEmail,
                $user,
                $oldEmailLang ?? $newEmailLang,
            );
            $this->controller->redirect(['user/profile']);
        }

        return $this->controller->render('edit-email-verify', [
            'form' => $form,
        ]);
    }
}
