<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v2;

use Override;
use Yii;
use app\models\Rule2;
use app\models\User;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction as BaseAction;

final class UserStatGachiAction extends BaseAction
{
    private ?User $user = null;

    #[Override]
    public function run(): string
    {
        $request = Yii::$app->getRequest();
        $this->user = User::findOne(['screen_name' => $request->get('screen_name')]);
        if ($this->user === null) {
            throw new NotFoundHttpException(Yii::t('app-show', 'Could not find user'));
        }

        if (($rule = Rule2::findOne(['key' => $request->get('rule')])) === null) {
            throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
        }

        return $this->controller->render('user-stat-gachi', [
            'user' => $this->user,
            'rule' => $rule,
        ]);
    }
}
