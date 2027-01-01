<?php

/**
 * @copyright Copyright (C) 2018-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\salmon;

use Yii;
use app\components\helpers\ListViewHelper;
use app\components\helpers\TypeHelper;
use app\components\web\HttpErrorTrait;
use app\enums\ListView;
use app\models\Salmon2;
use app\models\Salmon2FilterForm;
use app\models\User;
use yii\base\Action;
use yii\data\ActiveDataProvider;
use yii\helpers\Url;
use yii\web\Controller;
use yii\web\Cookie;
use yii\web\Response;

use function time;

use const SORT_DESC;

final class IndexAction extends Action
{
    use HttpErrorTrait;

    public function run(string $screen_name): string|Response
    {
        $controller = TypeHelper::instanceOf($this->controller, Controller::class);
        $user = User::findOne(['screen_name' => $screen_name]);
        if ($user === null) {
            self::error404();
        }

        // リスト表示モード切替
        $request = Yii::$app->getRequest();
        if (!TypeHelper::isBlank($request->get('v'))) {
            $view = ListView::tryFrom(TypeHelper::stringOrEmpty($request->get('v')));
            if ($view !== null) {
                Yii::$app->response->cookies->add(
                    new Cookie([
                        'name' => 'work-list',
                        'value' => $view->value,
                        'expire' => time() + 86400 * 366,
                    ]),
                );
            }

            $next = ListViewHelper::redirectParams('salmon/index', $request->getQueryParams());
            return $controller->redirect(Url::to($next));
        }

        $filter = Yii::createObject(Salmon2FilterForm::class);
        $filter->load(Yii::$app->request->getQueryParams());

        $query = Salmon2::find()
            ->orderBy(['id' => SORT_DESC])
            ->andWhere(['user_id' => $user->id])
            ->with([
                'failReason',
                'players',
                'players.gender',
                'players.special',
                'players.species',
                'stage',
                'titleAfter',
                'titleBefore',
                'waves',
            ]);
        $filter->decorateQuery($query);

        $viewMode = ListViewHelper::detect(
            $request->cookies->getValue('work-list'),
            $request->userAgent,
        );

        return $controller->render('index', [
            'user' => $user,
            'dataProvider' => new ActiveDataProvider([
                'query' => $query,
                'sort' => false,
            ]),
            'spMode' => $viewMode === ListView::Simple,
            'filter' => $filter,
            'permLink' => Url::to(
                ['salmon/index',
                    'screen_name' => $user->screen_name,
                    'filter' => $filter->toPermalinkParams(),
                ],
                true,
            ),
        ]);
    }
}
