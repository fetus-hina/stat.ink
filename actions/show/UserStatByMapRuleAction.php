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
use app\models\Map;
use app\models\Rule;
use app\models\User;
use yii\db\Query;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction as BaseAction;

use function array_merge;
use function asort;

final class UserStatByMapRuleAction extends BaseAction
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

        return $this->controller->render('user-stat-by-map-rule', array_merge(
            [
                'user' => $user,
                'filter' => $filter,
            ],
            $this->getData($user, $filter),
        ));
    }

    /**
     * @return array{
     *   data: array<string, array<string, array{win: int, lose: int}>>,
     *   mapNames: array<string, string>,
     *   ruleNames: array<string, string>
     * }
     */
    private function getData(User $user, BattleFilterForm $filter): array
    {
        $query = new Query()
            ->select([
                'map_key' => 'MAX({{map}}.[[key]])',
                'rule_key' => 'MAX({{rule}}.[[key]])',
                'result' => '(CASE WHEN {{battle}}.[[is_win]] = TRUE THEN \'win\' ELSE \'lose\' END)',
                'count' => 'COUNT(*)',
            ])
            ->from('battle')
            ->innerJoin('map', '{{battle}}.[[map_id]] = {{map}}.[[id]]')
            ->innerJoin('rule', '{{battle}}.[[rule_id]] = {{rule}}.[[id]]')
            ->innerJoin('lobby', '{{battle}}.[[lobby_id]] = {{lobby}}.[[id]]')
            ->leftJoin('game_mode', '{{rule}}.[[mode_id]] = {{game_mode}}.[[id]]')
            ->leftJoin('weapon', '{{battle}}.[[weapon_id]] = {{weapon}}.[[id]]')
            ->leftJoin('weapon_type', '{{weapon}}.[[type_id]] = {{weapon_type}}.[[id]]')
            ->leftJoin('subweapon', '{{weapon}}.[[subweapon_id]] = {{subweapon}}.[[id]]')
            ->leftJoin('special', '{{weapon}}.[[special_id]] = {{special}}.[[id]]')
            ->leftJoin('rank', '{{battle}}.[[rank_id]] = {{rank}}.[[id]]')
            ->leftJoin('rank_group', '{{rank}}.[[group_id]] = {{rank_group}}.[[id]]')
            ->andWhere([
                '{{battle}}.[[user_id]]' => $user->id,
                '{{battle}}.[[is_win]]' => [true, false],
                '{{lobby}}.[[key]]' => ['standard', 'fest'],
            ])
            ->groupBy(['{{battle}}.[[map_id]]', '{{battle}}.[[rule_id]]', '{{battle}}.[[is_win]]']);

        if (!$filter->hasErrors()) {
            $this->filter($query, $filter);
        }

        $maps = Map::find()->all();
        $rules = Rule::find()->all();

        $ret = [];
        foreach ($maps as $map) {
            $tmp = [];
            foreach ($rules as $rule) {
                $tmp[$rule->key] = [
                    'win' => 0,
                    'lose' => 0,
                ];
            }
            $ret[$map->key] = $tmp;
        }

        foreach ($query->createCommand()->queryAll() as $row) {
            $row = TypeHelper::array($row);
            $mapKey = TypeHelper::stringOrEmpty($row['map_key']);
            $ruleKey = TypeHelper::stringOrEmpty($row['rule_key']);
            $cell = $ret[$mapKey][$ruleKey] ?? ['win' => 0, 'lose' => 0];
            $cell[$row['result'] === 'win' ? 'win' : 'lose'] = TypeHelper::int($row['count']);
            $ret[$mapKey][$ruleKey] = $cell;
        }

        $maps2 = [];
        foreach ($maps as $map) {
            $maps2[$map->key] = Yii::t('app-map', $map->name);
        }
        asort($maps2);

        $rules2 = [];
        foreach ($rules as $rule) {
            $rules2[$rule->key] = Yii::t('app-rule', $rule->name);
        }
        asort($rules2);

        return [
            'data' => $ret,
            'mapNames' => $maps2,
            'ruleNames' => $rules2,
        ];
    }
}
