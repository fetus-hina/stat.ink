<?php

/**
 * @copyright Copyright (C) 2017-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Override;
use Yii;
use app\enums\HttpStatus;
use app\models\User;
use yii\helpers\Url;
use yii\web\Response;
use yii\web\ServerErrorHttpException;
use yii\web\ViewAction as BaseAction;

final class RegenerateApikeyAction extends BaseAction
{
    #[Override]
    public function run(): Response
    {
        $response = Yii::$app->response;
        if (($user = Yii::$app->user->identity) === null) {
            throw new ServerErrorHttpException();
        }
        $user->api_key = User::generateNewApiKey();
        // Only the key: the other attributes, such as the DNS check of the email, must not stop it
        if (!$user->save(true, ['api_key'])) {
            Yii::error(['Failed to regenerate the API key', $user->getErrors()], __METHOD__);
            Yii::$app->session->addFlash('danger', Yii::t('app-user', 'Please try again later.'));
        }
        return $response->redirect(Url::to(['user/profile'], true), HttpStatus::SeeOther->value);
    }
}
