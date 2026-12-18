<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show;

use Override;
use Yii;
use app\components\helpers\ListViewHelper;
use app\components\helpers\TypeHelper;
use app\enums\ListView;
use app\models\Battle;
use app\models\BattleFilterForm;
use app\models\User;
use yii\data\ActiveDataProvider;
use yii\data\Pagination;
use yii\helpers\Url;
use yii\web\Cookie;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction as BaseAction;

use function array_merge;
use function str_contains;
use function time;

use const SORT_DESC;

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

            $next = ListViewHelper::redirectParams('show/user', $request->getQueryParams());
            $this->controller->redirect(Url::to($next));
            return null;
        }

        $battle = Battle::find()
            ->with([
                'bonus',
                'lobby',
                'map',
                'rank',
                'rankAfter',
                'rule',
                'rule.mode',
                'weapon',
                'weapon.special',
                'weapon.subweapon',
            ])
            ->orderBy(['{{battle}}.[[id]]' => SORT_DESC]);

        $filter = new BattleFilterForm();
        $filter->load(Yii::$app->request->getQueryParams());
        $filter->screen_name = $user->screen_name;
        if ($filter->validate()) {
            $battle->filter($filter);
        }
        $summary = $battle->summary;

        $permLink = Url::to(
            array_merge(
                ['show/user', 'screen_name' => $user->screen_name],
                $filter->hasErrors() ? [] : $filter->toPermLink(),
            ),
            true,
        );

        $template = $this->getViewMode() === 'simple' ? 'user.simple.php' : 'user.php';
        return $this->controller->render($template, [
            'user' => $user,
            'battleDataProvider' => new ActiveDataProvider([
                'query' => $battle,
                'pagination' => Yii::createObject([
                    'class' => Pagination::class,
                    'pageSize' => 100,
                ]),
            ]),
            'summary' => $summary,
            'filter' => $filter,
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

        $ua = $request->userAgent ?? '';
        if (
            str_contains($ua, 'iPhone') ||
            str_contains($ua, 'Android') ||
            str_contains($ua, 'Windows Phone') ||
            str_contains($ua, 'iPod')
        ) {
            return 'simple';
        }

        return 'standard';
    }
}
