<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v2;

use Yii;
use app\components\helpers\TypeHelper;
use app\models\Region2;
use app\models\Splatfest2;
use app\models\User;
use app\models\UserStatSplatfest2Form;
use yii\base\Action;
use yii\web\NotFoundHttpException;

use const SORT_ASC;
use const SORT_DESC;

final class UserStatSplatfestAction extends Action
{
    private User $user;

    public function run(): string
    {
        $this->initUser();

        $model = $this->processInput();
        $region = $this->findRegion($model);

        return $this->controller->render('user-stat-splatfest', [
            'input' => $model,
            'region' => $region,
            'regions' => Region2::find()
                ->orderBy(['id' => SORT_ASC])
                ->all(),
            'splatfests' => Splatfest2::find()
                ->innerJoinWith(['splatfest2Regions'], false)
                ->andWhere(['splatfest2_region.region_id' => $region->id])
                ->orderBy(['splatfest2.term' => SORT_DESC])
                ->all(),
            'user' => $this->user,
        ]);
    }

    private function initUser(): void
    {
        $request = Yii::$app->request;
        $user = User::findOne(['screen_name' => TypeHelper::stringOrNull($request->get('screen_name')) ?? '']);
        if ($user === null) {
            throw new NotFoundHttpException(Yii::t('app-show', 'Could not find user'));
        }
        $this->user = $user;
    }

    private function processInput(): UserStatSplatfest2Form
    {
        $request = Yii::$app->request;
        return UserStatSplatfest2Form::validateData(
            ['region' => $request->get('region')],
        );
    }

    /**
     * Returns the region the user asked for, or the one guessed from their battles
     */
    private function findRegion(UserStatSplatfest2Form $model): Region2
    {
        $key = $model->regionKey();
        $region = $key !== null ? Region2::findOne(['key' => $key]) : null;

        return $region ?? $this->user->guessedSplatfest2Region;
    }
}
