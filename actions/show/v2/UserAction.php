<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v2;

use Override;
use Yii;
use app\components\helpers\ListViewHelper;
use app\components\helpers\TypeHelper;
use app\enums\ListView;
use app\models\Battle2;
use app\models\Battle2FilterForm;
use app\models\User;
use yii\data\ActiveDataProvider;
use yii\data\Pagination;
use yii\helpers\ArrayHelper;
use yii\helpers\Url;
use yii\web\Cookie;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction as BaseAction;

use function array_filter;
use function array_merge;
use function explode;
use function implode;
use function in_array;
use function sprintf;
use function str_contains;
use function str_starts_with;
use function time;

use const ARRAY_FILTER_USE_KEY;
use const SORT_DESC;

/**
 * @property-read string $viewMode
 */
final class UserAction extends BaseAction
{
    #[Override]
    public function run(): ?string
    {
        $request = Yii::$app->getRequest();
        $user = User::findOne(['screen_name' => $request->get('screen_name')]);
        if ($user === null) {
            throw new NotFoundHttpException(Yii::t('app-show', 'Could not find user'));
        }

        // リスト表示モード切替
        if (!TypeHelper::isBlank($request->get('v'))) {
            $view = ListView::tryFrom(TypeHelper::stringOrEmpty($request->get('v')));
            if ($view !== null) {
                Yii::$app->response->cookies->add(
                    new Cookie([
                        'name' => 'battle-list',
                        'value' => $view->value,
                        'expire' => time() + 86400 * 366,
                    ]),
                );
            }

            $next = ListViewHelper::redirectParams('show-v2/user', $request->getQueryParams());
            $this->controller->redirect(Url::to($next));
            return null;
        }

        $permLink = Url::to(
            ['show-v2/user', 'screen_name' => $user->screen_name],
            true,
        );

        $battle = Battle2::find()
            ->withFreshness()
            ->with([
                'agent',
                'festTitle',
                'festTitle.festTitleGenders',
                'festTitleAfter',
                'festTitleAfter.festTitleGenders',
                'freshnessModel',
                'gender',
                'lobby',
                'map',
                'mode',
                'myTeamFestTheme',
                'rank',
                'rankAfter',
                'rule',
                'specialBattle',
                'user',
                'version',
                'weapon',
                'weapon.special',
                'weapon.subweapon',
            ])
            ->andWhere(['user_id' => $user->id])
            ->orderBy(['battle2.id' => SORT_DESC]);

        $filter = Yii::createObject(Battle2FilterForm::class);
        $filter->screen_name = $user->screen_name;
        $filter->load(Yii::$app->request->getQueryParams());
        if ($filter->validate()) {
            // id_from, id_to が指定されているときは filter に id:<from>-<to> をセットして
            // リダイレクトする
            if (!TypeHelper::isBlank($filter->id_from) && !TypeHelper::isBlank($filter->id_to)) {
                $tmp = explode(' ', (string)$filter->filter);
                $tmp = ArrayHelper::withoutBlanks($tmp);
                $tmp = array_filter($tmp, static fn (string $value): bool => !str_starts_with($value, 'id:'));
                $tmp[] = sprintf('id:%d-%d', (int)$filter->id_from, (int)$filter->id_to);
                $filter->filter = implode(' ', $tmp);

                $next = [
                    'show-v2/user',
                    'screen_name' => $user->screen_name,
                    'filter' => array_filter(
                        $filter->attributes,
                        static fn (string $key): bool => !in_array($key, ['screen_name', 'id_from', 'id_to'], true),
                        ARRAY_FILTER_USE_KEY,
                    ),
                ];
                $this->controller->redirect(Url::to($next, true));
                return null;
            }

            $battle->applyFilter($filter);
            $permLink = Url::to(
                array_merge(
                    $filter->toPermLink(),
                    ['show-v2/user', 'screen_name' => $user->screen_name],
                ),
                true,
            );
        }

        $summary = $battle->summary;

        $template = $this->viewMode === 'simple' ? 'user.simple.php' : 'user';
        return $this->controller->render($template, [
            'user' => $user,
            'filter' => $filter,
            'battleDataProvider' => Yii::createObject([
                'class' => ActiveDataProvider::class,
                'query' => $battle,
                'pagination' => Yii::createObject([
                    'class' => Pagination::class,
                    'pageSize' => 100,
                ]),
                'sort' => false,
            ]),
            'summary' => $summary,
            'permLink' => $permLink,
        ]);
    }

    public function getViewMode(): string
    {
        $request = Yii::$app->request;
        $mode = null;
        if (($cookie = $request->cookies->get('battle-list')) !== null) {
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
}
