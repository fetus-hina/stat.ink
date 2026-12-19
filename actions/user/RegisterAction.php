<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\enums\RegisterMethod;
use app\models\LoginForm;
use app\models\RegisterForm;
use yii\web\Response;
use yii\web\ViewAction as BaseAction;

use function is_array;

final class RegisterAction extends BaseAction
{
    #[Override]
    public function run(): string|Response
    {
        $request = Yii::$app->getRequest();

        // Passkey registration is the default; the form itself is handled by PasskeySignup*Action
        $method = RegisterMethod::tryFrom(TypeHelper::stringOrEmpty($request->get('method')));
        if (!$request->isPost && $method !== RegisterMethod::Password) {
            return $this->controller->render('register', [
                'method' => RegisterMethod::Passkey,
                'register' => new RegisterForm(['scenario' => RegisterForm::SCENARIO_PASSKEY]),
            ]);
        }

        $form = new RegisterForm();
        if ($request->isPost) {
            $values = $request->post('RegisterForm');
            if (is_array($values)) {
                $form->setAttributes(TypeHelper::stringKeyed($values));
            }
            if ($form->validate()) {
                $user = $form->toUserModel();
                if ($user->save()) {
                    // ログインの動きを統一するためにログインフォームで認証かける
                    $login = new LoginForm();
                    $login->screen_name = $form->screen_name;
                    $login->password = $form->password;
                    if ($login->login()) {
                        return $this->controller->redirect(['user/profile']);
                    }
                }
            }
        }

        return $this->controller->render('register', [
            'method' => RegisterMethod::Password,
            'register' => $form,
        ]);
    }
}
