<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\showUser;

use Yii;
use app\components\helpers\Battle as BattleHelper;
use app\components\helpers\TypeHelper;
use app\models\User;
use yii\base\Action;
use yii\helpers\Url;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

use function trim;

final class ProfileAction extends Action
{
    public function run(?string $tab = null): ?string
    {
        $request = Yii::$app->request;
        $user = User::findOne(['screen_name' => $request->get('screen_name')]);
        if ($user === null) {
            throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
        }

        $tab = trim((string)$tab);
        if ($tab !== '1' && $tab !== '2' && $tab !== '') {
            TypeHelper::instanceOf($this->controller, Controller::class)->redirect(
                ['show-user/profile',
                    'screen_name' => $user->screen_name,
                ],
            );
            return null;
        }

        $permLink = Url::to(
            $tab === ''
                ? ['show-user/profile', 'screen_name' => $user->screen_name]
                : ['show-user/profile', 'screen_name' => $user->screen_name, 'tab' => $tab],
            true,
        );
        [$activityFrom, $activityTo] = BattleHelper::getActivityDisplayRange();

        return $this->controller->render('profile', [
            'activityFrom' => $activityFrom,
            'activityTo' => $activityTo,
            'permLink' => $permLink,
            'tab' => $tab,
            'user' => $user,
        ]);
    }
}
