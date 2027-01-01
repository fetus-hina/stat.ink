<?php

/**
 * @copyright Copyright (C) 2024-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Yii;
use app\components\helpers\TypeHelper;
use app\models\RenameScreenNameForm;
use yii\base\Action;
use yii\web\Controller;
use yii\web\Response;
use yii\web\ServerErrorHttpException;

use function headers_sent;

final class EditScreenNameAction extends Action
{
    public function run(): string|Response
    {
        $request = Yii::$app->request;
        $form = Yii::createObject(RenameScreenNameForm::class);
        if (
            $request->isPost &&
            $form->load($request->getBodyParamsAsArray()) &&
            $form->validate()
        ) {
            if (($user = Yii::$app->user->identity) === null) {
                throw new ServerErrorHttpException();
            }

            $user->screen_name = TypeHelper::string($form->screen_name);
            // Only the name: the other attributes, such as the DNS check of the email, must not stop it
            if ($user->save(true, ['screen_name'])) {
                if (!headers_sent()) {
                    Yii::$app->session->regenerateID(true);
                }

                return TypeHelper::instanceOf($this->controller, Controller::class)->redirect(['/user/profile']);
            }

            Yii::error(['Failed to update the screen name', $user->getErrors()], __METHOD__);
            Yii::$app->session->addFlash('danger', Yii::t('app-user', 'Please try again later.'));
            $user->refresh(); // The page shows the current name
        }

        return $this->controller->render('edit-screen-name', [
            'model' => $form,
        ]);
    }
}
