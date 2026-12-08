<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\controllers;

use Override;
use Yii;
use app\actions\salmon\FeedAction;
use app\components\helpers\ListViewHelper;
use app\components\helpers\TypeHelper;
use app\components\web\Controller;
use app\enums\ListView;
use app\models\Salmon2;
use app\models\Salmon2DeleteForm;
use app\models\Salmon2FilterForm;
use app\models\User;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\AccessRule;
use yii\filters\VerbFilter;
use yii\helpers\Url;
use yii\web\Cookie;

use function str_contains;
use function time;

use const SORT_DESC;

final class SalmonController extends Controller
{
    #[Override]
    public $layout = 'main';

    #[Override]
    public function behaviors(): array
    {
        return [
            [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['post'],
                    'edit' => ['head', 'get', 'post'],
                    '*' => ['head', 'get'],
                ],
            ],
            [
                'class' => AccessControl::class,
                'only' => [
                    'delete',
                    'edit',
                ],
                'rules' => [
                    [
                        'actions' => [
                            'delete',
                            'edit',
                        ],
                        'roles' => ['@'],
                        'allow' => true,
                    ],
                ],
                'ruleConfig' => [
                    'class' => AccessRule::class,
                    'matchCallback' => static function ($rule, $action): bool {
                        $model = Salmon2::findOne([
                            'id' => Yii::$app->getRequest()->get('id'),
                        ]);
                        if ($model === null) {
                            static::error404();
                        }
                        return $model->isEditable;
                    },
                ],
            ],
        ];
    }

    #[Override]
    public function actions(): array
    {
        return [
            'feed' => FeedAction::class,
        ];
    }

    public function actionIndex(string $screen_name): ?string
    {
        $user = User::findOne(['screen_name' => $screen_name]);
        if ($user === null) {
            static::error404();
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
            $this->redirect(Url::to($next));
            return null;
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

        return $this->render('index', [
            'user' => $user,
            'dataProvider' => new ActiveDataProvider([
                'query' => $query,
                'sort' => false,
            ]),
            'spMode' => $this->getIndexViewMode() === 'simple',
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

    public function actionView(string $screen_name, int $id): ?string
    {
        $model = Salmon2::findOne(['id' => $id]);
        if ($model === null) {
            static::error404();
        }

        if ($model->user->screen_name !== $screen_name) {
            $this->redirect(
                ['salmon/view', 'id' => $model->id, 'screen_name' => $model->user->screen_name],
                301,
            );
            return null;
        }

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    public function getIndexViewMode(): string
    {
        $request = Yii::$app->getRequest();
        $mode = null;
        if (($cookie = $request->cookies->get('work-list')) !== null) {
            $mode = $cookie->value;
        }

        if ($mode === 'simple' || $mode === 'standard') {
            return $mode;
        }

        $ua = (string)$request->userAgent;
        if (str_contains($ua, 'iPod') || str_contains($ua, 'iPhone')) {
            return 'simple';
        }

        if (str_contains($ua, 'Android')) {
            return 'simple';
        }

        if (str_contains($ua, 'Windows Phone')) {
            return 'simple';
        }

        return 'standard';
    }

    public function actionEdit(string $screen_name, int $id): ?string
    {
        $model = Salmon2::findOne([
            'id' => $id,
        ]);
        if ($model === null) {
            static::error404();
        }
        if ($model->user->screen_name !== $screen_name) {
            $this->redirect(
                ['salmon/view',
                    'id' => $model->id,
                    'screen_name' => $model->user->screen_name,
                ],
            );
            return null;
        }
        if (!$model->isEditable) {
            static::error403();
        }

        return $this->render('edit', [
            'model' => $model,
            'deleteForm' => Yii::createObject(Salmon2DeleteForm::class),
        ]);
    }

    public function actionDelete(string $screen_name, int $id): ?string
    {
        $model = Salmon2::findOne([
            'id' => $id,
        ]);
        if ($model === null) {
            static::error404();
        }
        if ($model->user->screen_name !== $screen_name) {
            $this->redirect(
                ['salmon/view',
                    'id' => $model->id,
                    'screen_name' => $model->user->screen_name,
                ],
            );
            return null;
        }
        if (!$model->isEditable) {
            static::error403();
        }

        $form = Yii::createObject(Salmon2DeleteForm::class);
        $form->load(Yii::$app->request->getBodyParamsAsArray());
        $form->model = $model;
        if ($form->delete()) {
            $this->redirect(
                ['salmon/index',
                    'screen_name' => $model->user->screen_name,
                ],
            );
            return null;
        }

        return $this->render('edit', [
            'model' => $model,
            'deleteForm' => $form,
            //TODO: editForm
        ]);
    }
}
