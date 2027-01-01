<?php

/**
 * @copyright Copyright (C) 2015-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show;

use Override;
use Yii;
use app\enums\HttpStatus;
use app\models\User;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\ViewAction as BaseAction;

final class UserStatWeaponAction extends BaseAction
{
    #[Override]
    public function run(): Response
    {
        $request = Yii::$app->getRequest();
        $user = User::findOne(['screen_name' => $request->get('screen_name')]);
        if ($user === null) {
            throw new NotFoundHttpException(Yii::t('app-show', 'Could not find user'));
        }

        return $this->controller->redirect(
            ['show/user-stat-by-weapon', 'screen_name' => $user->screen_name],
            HttpStatus::MovedPermanently->value,
        );
    }
}
