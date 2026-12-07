<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v2;

use Override;
use Yii;
use app\models\Battle2;
use yii\helpers\ArrayHelper;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\ViewAction as BaseAction;

use function array_map;

final class BattleAction extends BaseAction
{
    #[Override]
    public function run(): string|Response
    {
        $request = Yii::$app->getRequest();

        $battle = Battle2::find()
            ->withFreshness()
            ->andWhere(['battle2.id' => $request->get('battle')])
            ->with([
                'myTeamPlayers',
                'myTeamPlayers.rank',
                'hisTeamPlayers',
                'hisTeamPlayers.rank',
            ])
            ->with(ArrayHelper::toFlatten(array_map(
                static fn (string $base): array => [
                    "{$base}",
                    "{$base}.primaryAbility",
                    "{$base}.gear",
                    "{$base}.secondaries.ability",
                ],
                [
                    'headgear',
                    'clothing',
                    'shoes',
                ],
            )))
            ->limit(1)
            ->one();
        if ($battle === null) {
            throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
        }

        if ($battle->user->screen_name !== $request->get('screen_name')) {
            return $this->controller->redirect([
                'show-v2/battle',
                'screen_name' => $battle->user->screen_name,
                'battle' => $battle->id,
            ]);
        }

        return $this->controller->render('battle', [
            'battle' => $battle,
        ]);
    }
}
