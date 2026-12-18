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
use app\components\helpers\AppParams;
use app\components\helpers\TypeHelper;
use app\models\EmailForm;
use app\models\EmailVerifyForm;
use yii\web\ServerErrorHttpException;
use yii\web\ViewAction;

use function array_slice;
use function is_array;
use function time;

final class EditEmailAction extends ViewAction
{
    #[Override]
    public function run(): ?string
    {
        $request = Yii::$app->request;
        $form = Yii::createObject(EmailForm::class);
        if ($request->isPost) {
            $params = $request->bodyParams;
            $form->load(is_array($params) ? $params : []);
            if ($form->validate()) {
                if (($user = Yii::$app->user->identity) === null) {
                    throw new ServerErrorHttpException();
                }
                if (TypeHelper::isBlank($form->email)) {
                    // Cleared
                    if (!TypeHelper::isBlank($user->email)) {
                        $oldEmail = $user->email;
                        $oldEmailLang = $user->emailLang;

                        $user->email = null;
                        $user->email_lang_id = null;
                        if (!$user->save(true, ['email', 'email_lang_id'])) {
                            throw new ServerErrorHttpException('Could not clear the email address');
                        }

                        AddressUpdatedEmailSender::sendAddressUpdatedEmail(
                            (string)$oldEmail,
                            null,
                            $user,
                            $oldEmailLang,
                        );
                    }
                    $this->controller->redirect(['user/profile']);
                    return null;
                } elseif ($form->email === $user->email) {
                    $this->controller->redirect(['user/profile']);
                    return null;
                }

                // Generate verify code
                $verifyCode = AddressUpdatedEmailSender::generateVerifyCode();
                $session = Yii::$app->session->get(EmailVerifyForm::SESSION_KEY);
                if (!is_array($session)) {
                    $session = [];
                }

                // Re-issuing for the same address moves it to the newest position
                $email = TypeHelper::string($form->email);
                unset($session[$email]);
                $session[$email] = [
                    'code' => $verifyCode,
                    'time' => time(),
                ];

                // Keep only the newest entries (FIFO)
                $session = array_slice(
                    $session,
                    -EmailVerifyForm::SESSION_MAX_ENTRIES,
                    preserve_keys: true,
                );
                Yii::$app->session->set(EmailVerifyForm::SESSION_KEY, $session);

                // Send verify code to user's email address
                $mail = Yii::$app->mailer->compose(
                    ['text' => '@app/views/email/update-email-verify'],
                    [
                        'lang' => Yii::$app->language,
                        'code' => $verifyCode,
                    ],
                );
                $mail->setFrom(AppParams::notifyEmail())
                    ->setTo($form->email)
                    ->setSubject(Yii::t(
                        'app-email',
                        '[{site}] {name} (@{screen_name}): Verification code',
                        [
                            'name' => $user->name,
                            'screen_name' => $user->screen_name,
                            'site' => Yii::$app->name,
                        ],
                        Yii::$app->language,
                    ))
                    ->send();
                unset($mail);

                // TODO: Warning email

                $verifyForm = Yii::createObject(EmailVerifyForm::class);
                $verifyForm->realEmail = TypeHelper::string($form->email);
                return $this->controller->render('edit-email-verify', [
                    'form' => $verifyForm,
                ]);
            }
        }

        return $this->controller->render('edit-email', [
            'form' => $form,
        ]);
    }
}
