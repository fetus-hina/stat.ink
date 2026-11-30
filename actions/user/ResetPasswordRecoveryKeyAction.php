<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Yii;
use app\components\helpers\TypeHelper;
use app\models\ResetPasswordRecoveryKeyForm;
use yii\base\Action;
use yii\base\InvalidConfigException;
use yii\helpers\ArrayHelper;
use yii\web\Controller;
use yii\web\Request;
use yii\web\Response;

use function compact;
use function implode;
use function is_array;
use function is_string;

final class ResetPasswordRecoveryKeyAction extends Action
{
    public function run(): string|Response
    {
        $cfToken = ArrayHelper::getValue(Yii::$app->params, 'cloudflareTurnstile.siteKey');
        if (!is_string($cfToken)) {
            throw new InvalidConfigException('Cloudflare Turnstile is not configured.');
        }

        $request = TypeHelper::instanceOf(Yii::$app->request, Request::class);
        $form = Yii::createObject(ResetPasswordRecoveryKeyForm::class);
        if ($request->isPost) {
            $params = $request->post();
            if ($form->load(is_array($params) ? $params : [])) {
                $form->cf_turnstile_response = TypeHelper::stringOrNull($request->post('cf-turnstile-response')) ?? '';
                if (
                    $form->validate() &&
                    $form->updatePassword()
                ) {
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
        $form->recovery_key = null;
        $form->password = null;
        $form->password_repeat = null;
        $form->cf_turnstile_response = null;

        return $this->controller->render('reset-password-recovery-key', compact('cfToken', 'form'));
    }
}
