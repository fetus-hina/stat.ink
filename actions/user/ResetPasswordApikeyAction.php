<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Yii;
use app\components\helpers\AppParams;
use app\components\helpers\TypeHelper;
use app\models\ResetPasswordApikeyForm;
use yii\base\Action;
use yii\base\InvalidConfigException;
use yii\web\Controller;
use yii\web\Request;
use yii\web\Response;

use function compact;
use function implode;
use function is_array;

final class ResetPasswordApikeyAction extends Action
{
    public function run(): string|Response
    {
        $turnstile = AppParams::cloudflareTurnstile()
            ?? throw new InvalidConfigException('Cloudflare Turnstile is not configured.');
        $cfToken = $turnstile->siteKey;

        $request = TypeHelper::instanceOf(Yii::$app->request, Request::class);
        $form = Yii::createObject(ResetPasswordApikeyForm::class);
        if ($request->isPost) {
            $params = $request->post();
            if ($form->load(is_array($params) ? $params : [])) {
                $form->cf_turnstile_response = TypeHelper::stringOrNull($request->post('cf-turnstile-response')) ?? '';
                if (
                    $form->validate() &&
                    $form->updatePassword()
                ) {
                    $form->sendEmail();

                    Yii::$app->session->addFlash(
                        'success',
                        implode("\n", [
                            Yii::t('app-user', 'Your password has been changed successfully.'),
                            Yii::t('app-user', 'Please log in with your new password.'),
                        ]),
                    );

                    return TypeHelper::instanceOf($this->controller, Controller::class)
                      ->redirect(['user/login']);
                }
            }
        }

        // Clear sensitive data
        $form->password = null;
        $form->password_repeat = null;
        $form->cf_turnstile_response = null;

        return $this->controller->render('reset-password-apikey', compact('cfToken', 'form'));
    }
}
