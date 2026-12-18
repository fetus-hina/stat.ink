<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show;

use Override;
use Yii;
use app\actions\show\userStatCauseOfDeath\DeathCount;
use app\components\helpers\TypeHelper;
use app\models\BattleFilterForm;
use app\models\CauseOfDeathGroupForm;
use app\models\DeathReason;
use app\models\User;
use app\models\Weapon;
use yii\db\Query;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction as BaseAction;

use function array_keys;
use function array_map;

final class UserStatCauseOfDeathAction extends BaseAction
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

        $group = new CauseOfDeathGroupForm();
        $group->load(Yii::$app->request->getQueryParams());
        $group->validate();

        return $this->controller->render('user-stat-cause-of-death', [
            'user' => $user,
            'list' => $this->getList($user, $filter, $group),
            'filter' => $filter,
            'group' => $group,
        ]);
    }

    /**
     * @return list<DeathCount>
     */
    public function getList(
        User $user,
        BattleFilterForm $filter,
        CauseOfDeathGroupForm $group,
    ): array {
        $query = new Query()
            ->from('battle')
            ->innerJoin(
                'battle_death_reason',
                '{{battle}}.[[id]] = {{battle_death_reason}}.[[battle_id]]',
            )
            ->innerJoin(
                'death_reason',
                '{{battle_death_reason}}.[[reason_id]] = {{death_reason}}.[[id]]',
            )
            ->leftJoin('rule', '{{battle}}.[[rule_id]] = {{rule}}.[[id]]')
            ->leftJoin('game_mode', '{{rule}}.[[mode_id]] = {{game_mode}}.[[id]]')
            ->leftJoin('lobby', '{{battle}}.[[lobby_id]] = {{lobby}}.[[id]]')
            ->leftJoin('map', '{{battle}}.[[map_id]] = {{map}}.[[id]]')
            ->leftJoin('weapon', '{{battle}}.[[weapon_id]] = {{weapon}}.[[id]]')
            ->leftJoin('weapon_type', '{{weapon}}.[[type_id]] = {{weapon_type}}.[[id]]')
            ->leftJoin('subweapon', '{{weapon}}.[[subweapon_id]] = {{subweapon}}.[[id]]')
            ->leftJoin('special', '{{weapon}}.[[special_id]] = {{special}}.[[id]]')
            ->leftJoin('rank', '{{battle}}.[[rank_id]] = {{rank}}.[[id]]')
            ->leftJoin('rank_group', '{{rank}}.[[group_id]] = {{rank_group}}.[[id]]')
            ->andWhere(['{{battle}}.[[user_id]]' => $user->id]);
        if (!$filter->hasErrors()) {
            $this->filter($query, $filter);
        }

        return match ($group->hasErrors() ? null : $group->level) {
            'canonical' => $this->getListCanonical($query),
            'main-weapon' => $this->getListMainWeapon($query),
            'type' => $this->getListType($query),
            default => $this->getListAsIs($query),
        };
    }

    /**
     * @return list<DeathCount>
     */
    protected function getListAsIs(Query $query): array
    {
        $query
            ->select([
                'reason_id' => '{{death_reason}}.[[id]]',
                'count' => 'SUM({{battle_death_reason}}.[[count]])',
            ])
            ->groupBy('{{death_reason}}.[[id]]');

        $counts = [];
        foreach ($query->createCommand()->queryAll() as $row) {
            $row = TypeHelper::array($row);
            $counts[TypeHelper::int($row['reason_id'])] = TypeHelper::int($row['count']);
        }

        $deathReasons = $this->getDeathReasonNames(array_keys($counts));

        $ret = [];
        foreach ($counts as $reasonId => $count) {
            $ret[] = new DeathCount($deathReasons[$reasonId] ?? '?', $count);
        }

        return DeathCount::sort($ret);
    }

    /**
     * @return list<DeathCount>
     */
    protected function getListCanonical(Query $query): array
    {
        return $this->getListMainWeaponImpl($query, 'canonical_id');
    }

    /**
     * @return list<DeathCount>
     */
    protected function getListMainWeapon(Query $query): array
    {
        return $this->getListMainWeaponImpl($query, 'main_group_id');
    }

    /**
     * @param 'canonical_id'|'main_group_id' $column
     * @return list<DeathCount>
     */
    private function getListMainWeaponImpl(Query $query, string $column): array
    {
        $query
            ->select([
                'reason_id' => '{{death_reason}}.[[id]]',
                'canonical_id' => 'MAX({{deadly_weapon}}.[[canonical_id]])',
                'main_group_id' => 'MAX({{deadly_weapon}}.[[main_group_id]])',
                'count' => 'SUM({{battle_death_reason}}.[[count]])',
            ])
            ->leftJoin(
                '{{weapon}} {{deadly_weapon}}',
                '{{death_reason}}.[[weapon_id]] = {{deadly_weapon}}.[[id]]',
            )
            ->groupBy('{{death_reason}}.[[id]]');

        // The deaths by weapons are summed up for each group of weapons, and the others are listed as they are
        $weaponCounts = [];
        $otherCounts = [];
        foreach ($query->createCommand()->queryAll() as $row) {
            $row = TypeHelper::array($row);
            $count = TypeHelper::int($row['count']);
            $weaponId = TypeHelper::intOrNull($row[$column]);
            if ($weaponId === null) {
                $otherCounts[] = [TypeHelper::int($row['reason_id']), $count];
            } else {
                $weaponCounts[$weaponId] = ($weaponCounts[$weaponId] ?? 0) + $count;
            }
        }

        $deathReasons = $this->getDeathReasonNames(
            array_map(static fn (array $other): int => $other[0], $otherCounts),
        );

        $weapons = [];
        foreach (Weapon::findAll(['id' => array_keys($weaponCounts)]) as $weapon) {
            $name = Yii::t('app-weapon', $weapon->name);
            $weapons[$weapon->id] = $column === 'canonical_id'
                ? $name
                : Yii::t('app', '{0} etc.', [$name]);
        }

        $ret = [];
        foreach ($weaponCounts as $weaponId => $count) {
            $ret[] = new DeathCount($weapons[$weaponId] ?? '?', $count);
        }
        foreach ($otherCounts as [$reasonId, $count]) {
            $ret[] = new DeathCount($deathReasons[$reasonId] ?? '?', $count);
        }

        return DeathCount::sort($ret);
    }

    /**
     * @return list<DeathCount>
     */
    protected function getListType(Query $query): array
    {
        $query
            ->select([
                'id' => '{{death_reason_type}}.[[id]]',
                'name' => 'MAX({{death_reason_type}}.[[name]])',
                'count' => 'SUM({{battle_death_reason}}.[[count]])',
            ])
            ->leftJoin('{{death_reason_type}}', '{{death_reason}}.[[type_id]] = {{death_reason_type}}.[[id]]')
            ->groupBy('{{death_reason_type}}.[[id]]');

        $ret = [];
        foreach ($query->createCommand()->queryAll() as $row) {
            $row = TypeHelper::array($row);
            $ret[] = new DeathCount(
                Yii::t('app-death', $row['id'] === null ? 'Unknown' : TypeHelper::string($row['name'])),
                TypeHelper::int($row['count']),
            );
        }

        return DeathCount::sort($ret);
    }

    /**
     * @param int[] $ids
     * @return array<int, string> The translated names of the causes of death, indexed by the IDs
     */
    private function getDeathReasonNames(array $ids): array
    {
        $names = [];
        foreach (DeathReason::find()->with('type')->andWhere(['id' => $ids])->all() as $deathReason) {
            $names[$deathReason->id] = $deathReason->getTranslatedName();
        }

        return $names;
    }
}
