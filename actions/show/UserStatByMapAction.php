<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\BattleFilterForm;
use app\models\User;
use yii\db\Query;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction as BaseAction;

final class UserStatByMapAction extends BaseAction
{
    use UserStatFilterTrait;

    #[Override]
    public function run(): string
    {
        $request = Yii::$app->getRequest();
        $user = User::findOne(['screen_name' => $request->get('screen_name')]);
        if ($user === null) {
            throw new NotFoundHttpException(Yii::t('app-show', 'Could not find user'));
        }

        $filter = new BattleFilterForm();
        $filter->load(Yii::$app->request->getQueryParams());
        $filter->screen_name = $user->screen_name;
        $filter->validate();
        // if ($filter->validate()) {
        //     $battle->filter($filter);
        // }

        return $this->controller->render('user-stat-by-map', [
            'user' => $user,
            'filter' => $filter,
            'data' => $this->getData($user, $filter),
        ]);
    }

    /**
     * @return array<string, array{name: string, win: int, lose: int}>
     */
    private function getData(User $user, BattleFilterForm $filter): array
    {
        $query = new Query()
            ->select([
                'map_key' => 'MAX({{map}}.[[key]])',
                'map_name' => 'MAX({{map}}.[[name]])',
                'result' => '(CASE WHEN {{battle}}.[[is_win]] = TRUE THEN \'win\' ELSE \'lose\' END)',
                'count' => 'COUNT(*)',
            ])
            ->from('battle')
            ->innerJoin('map', '{{battle}}.[[map_id]] = {{map}}.[[id]]')
            ->leftJoin('lobby', '{{battle}}.[[lobby_id]] = {{lobby}}.[[id]]')
            ->leftJoin('rule', '{{battle}}.[[rule_id]] = {{rule}}.[[id]]')
            ->leftJoin('game_mode', '{{rule}}.[[mode_id]] = {{game_mode}}.[[id]]')
            ->leftJoin('weapon', '{{battle}}.[[weapon_id]] = {{weapon}}.[[id]]')
            ->leftJoin('weapon_type', '{{weapon}}.[[type_id]] = {{weapon_type}}.[[id]]')
            ->leftJoin('subweapon', '{{weapon}}.[[subweapon_id]] = {{subweapon}}.[[id]]')
            ->leftJoin('special', '{{weapon}}.[[special_id]] = {{special}}.[[id]]')
            ->leftJoin('rank', '{{battle}}.[[rank_id]] = {{rank}}.[[id]]')
            ->leftJoin('rank_group', '{{rank}}.[[group_id]] = {{rank_group}}.[[id]]')
            ->andWhere(['{{battle}}.[[user_id]]' => $user->id])
            ->andWhere(['in', '{{battle}}.[[is_win]]', [true, false]])
            ->groupBy(['{{battle}}.[[map_id]]', '{{battle}}.[[is_win]]']);

        if (!$filter->hasErrors()) {
            $this->filter($query, $filter);
        }

        $maps = [];
        foreach ($query->createCommand()->queryAll() as $row) {
            $row = TypeHelper::array($row);
            $mapKey = TypeHelper::stringOrEmpty($row['map_key']);
            if (!isset($maps[$mapKey])) {
                $maps[$mapKey] = [
                    'name' => Yii::t('app-map', TypeHelper::string($row['map_name'])),
                    'win' => 0,
                    'lose' => 0,
                ];
            }
            $maps[$mapKey][$row['result'] === 'win' ? 'win' : 'lose'] = TypeHelper::int($row['count']);
        }
        return $maps;
    }
}
