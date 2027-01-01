<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Override;
use Yii;
use app\enums\HttpStatus;
use yii\helpers\Url;
use yii\web\Response;
use yii\web\ServerErrorHttpException;
use yii\web\ViewAction as BaseAction;

final class ClearLoginWithDiscordAction extends BaseAction
{
    #[Override]
    public function run(): Response
    {
        $response = Yii::$app->response;

        if (($user = Yii::$app->user->identity) === null) {
            throw new ServerErrorHttpException();
        }
        $info = $user->loginWithDiscord;
        if ($info !== null) {
            $info->delete();
        }
        return $response->redirect(Url::to(['user/profile'], true), HttpStatus::SeeOther->value);
    }
}
