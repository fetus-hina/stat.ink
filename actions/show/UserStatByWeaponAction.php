<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show;

use Override;
use Yii;
use app\actions\show\userStatByWeapon\WeaponRow;
use app\components\helpers\TypeHelper;
use app\models\BattleFilterForm;
use app\models\User;
use yii\db\Query;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction as BaseAction;

use function implode;
use function sprintf;
use function usort;

final class UserStatByWeaponAction extends BaseAction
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

        return $this->controller->render('user-stat-by-weapon', [
            'user' => $user,
            'list' => $this->getList($user, $filter),
            'filter' => $filter,
        ]);
    }

    /**
     * @return list<WeaponRow>
     */
    public function getList(User $user, BattleFilterForm $filter): array
    {
        $query = new Query()
            ->select([
                'weapon_key' => 'MAX({{weapon}}.[[key]])',
                'weapon_name' => 'MAX({{weapon}}.[[name]])',
                'battles' => 'COUNT(*)',
                'battles_win' => 'SUM(CASE WHEN {{battle}}.[[is_win]] = TRUE THEN 1 ELSE 0 END)',
                'kills' => sprintf('SUM(CASE %s END)', implode(' ', [
                    'WHEN {{battle}}.[[kill]] IS NULL THEN 0',
                    'WHEN {{battle}}.[[death]] IS NULL THEN 0',
                    'ELSE {{battle}}.[[kill]]',
                ])),
                'deaths' => sprintf('SUM(CASE %s END)', implode(' ', [
                    'WHEN {{battle}}.[[kill]] IS NULL THEN 0',
                    'WHEN {{battle}}.[[death]] IS NULL THEN 0',
                    'ELSE {{battle}}.[[death]]',
                ])),
                'kd_available' => sprintf('SUM(CASE %s END)', implode(' ', [
                    'WHEN {{battle}}.[[kill]] IS NULL THEN 0',
                    'WHEN {{battle}}.[[death]] IS NULL THEN 0',
                    'ELSE 1',
                ])),
            ])
            ->from('battle')
            ->innerJoin('weapon', '{{battle}}.[[weapon_id]] = {{weapon}}.[[id]]')
            ->innerJoin('weapon_type', '{{weapon}}.[[type_id]] = {{weapon_type}}.[[id]]')
            ->innerJoin('subweapon', '{{weapon}}.[[subweapon_id]] = {{subweapon}}.[[id]]')
            ->innerJoin('special', '{{weapon}}.[[special_id]] = {{special}}.[[id]]')
            ->leftJoin('rule', '{{battle}}.[[rule_id]] = {{rule}}.[[id]]')
            ->leftJoin('game_mode', '{{rule}}.[[mode_id]] = {{game_mode}}.[[id]]')
            ->leftJoin('lobby', '{{battle}}.[[lobby_id]] = {{lobby}}.[[id]]')
            ->leftJoin('map', '{{battle}}.[[map_id]] = {{map}}.[[id]]')
            ->leftJoin('rank', '{{battle}}.[[rank_id]] = {{rank}}.[[id]]')
            ->leftJoin('rank_group', '{{rank}}.[[group_id]] = {{rank_group}}.[[id]]')
            ->andWhere([
                '{{battle}}.[[user_id]]' => $user->id,
                '{{battle}}.[[is_win]]' => [ true, false ],
            ])
            ->groupBy('{{battle}}.[[weapon_id]]');
        if (!$filter->hasErrors()) {
            $this->filter($query, $filter);
        }
        $list = [];
        foreach ($query->all() as $row) {
            $list[] = WeaponRow::fromRow(TypeHelper::array($row));
        }
        usort($list, static fn (WeaponRow $a, WeaponRow $b): int => $b->battles <=> $a->battles);
        return $list;
    }
}
