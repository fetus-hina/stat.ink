<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire;

use Override;
use Yii;
use app\actions\entire\weapons\GroupStats;
use app\actions\entire\weapons\RuleStats;
use app\actions\entire\weapons\RuleWeapons;
use app\actions\entire\weapons\UserWeapon;
use app\actions\entire\weapons\WeaponEntry;
use app\components\helpers\KillRatio;
use app\components\helpers\TypeHelper;
use app\models\GameMode;
use app\models\Rule;
use app\models\Special;
use app\models\StatWeapon;
use app\models\StatWeaponBattleCount;
use app\models\Subweapon;
use app\models\Weapon;
use yii\db\Query;
use yii\web\ViewAction;

use function array_map;
use function array_shift;
use function array_values;
use function sprintf;
use function strnatcasecmp;
use function usort;

use const SORT_ASC;

/**
 * @property-read list<RuleStats> $entireWeapons
 * @property-read list<UserWeapon> $userWeapons
 */
final class WeaponsAction extends ViewAction
{
    #[Override]
    public function run(): string
    {
        return $this->controller->render('weapons', [
            'entire' => $this->entireWeapons,
            'users' => $this->userWeapons,
        ]);
    }

    /**
     * @return list<RuleStats>
     */
    public function getEntireWeapons(): array
    {
        $rules = [];
        foreach (GameMode::find()->orderBy(['id' => SORT_ASC])->all() as $mode) {
            $tmp = [];
            foreach ($mode->rules as $rule) {
                $weapons = $this->getEntireWeaponsByRule($rule);
                $tmp[] = new RuleStats(
                    key: $rule->key,
                    name: Yii::t('app-rule', $rule->name),
                    data: $weapons,
                    sub: $this->convertWeapons2Sub($weapons),
                    special: $this->convertWeapons2Special($weapons),
                );
            }
            usort($tmp, static fn (RuleStats $a, RuleStats $b): int => strnatcasecmp($a->name, $b->name));
            while ($tmp !== []) {
                $rules[] = array_shift($tmp);
            }
        }
        return $rules;
    }

    private function getEntireWeaponsByRule(Rule $rule): RuleWeapons
    {
        $query = StatWeapon::find()
            ->with([
                'weapon',
                'weapon.subweapon',
                'weapon.special',
            ])
            ->andWhere(['{{stat_weapon}}.[[rule_id]]' => $rule->id]);

        $totalPlayers = 0;
        $list = array_map(
            static function (StatWeapon $model) use (&$totalPlayers): WeaponEntry {
                $totalPlayers += $model->players;
                return new WeaponEntry(
                    subweapon: new KeyName(
                        $model->weapon->subweapon->key,
                        Yii::t('app-subweapon', $model->weapon->subweapon->name),
                    ),
                    special: new KeyName(
                        $model->weapon->special->key,
                        Yii::t('app-special', $model->weapon->special->name),
                    ),
                    key: $model->weapon->key,
                    name: Yii::t('app-weapon', $model->weapon->name),
                    count: $model->players,
                    avg_kill: $model->players > 0
                        ? $model->total_kill / $model->players
                        : null,
                    sum_kill: $model->total_kill,
                    avg_death: $model->players > 0
                        ? $model->total_death / $model->players
                        : null,
                    sum_death: $model->total_death,
                    kr: KillRatio::fromCounts($model->total_kill, $model->total_death),
                    wp: $model->players > 0
                        ? $model->win_count / $model->players
                        : null,
                    win_count: $model->win_count,
                    avg_inked: $model->point_available > 0
                        ? ($model->total_point ?? 0) / $model->point_available
                        : null,
                );
            },
            $query->all(),
        );

        // The values are null only without players, which the count sorts first
        usort(
            $list,
            static fn (WeaponEntry $a, WeaponEntry $b): int => $b->count <=> $a->count
                ?: ($b->wp ?? 0) <=> ($a->wp ?? 0)
                ?: ($b->avg_kill ?? 0) <=> ($a->avg_kill ?? 0)
                ?: ($b->avg_death ?? 0) <=> ($a->avg_death ?? 0)
                ?: strnatcasecmp($a->name, $b->name),
        );

        $battleCount = StatWeaponBattleCount::findOne(['rule_id' => $rule->id]);

        return new RuleWeapons(
            battle_count: $battleCount !== null ? $battleCount->count : 0,
            player_count: $totalPlayers,
            weapons: $list,
        );
    }

    /**
     * @return list<UserWeapon>
     */
    public function getUserWeapons(): array
    {
        $favWeaponQuery = new Query()
            ->select('*')
            ->from('{{user_weapon}} AS {{m}}')
            ->andWhere([
                'not exists',
                new Query()
                    ->select('(1)')
                    ->from('{{user_weapon}} AS {{s}}')
                    ->andWhere('{{m}}.[[user_id]] = {{s}}.[[user_id]]')
                    ->andWhere('{{m}}.[[count]] < {{s}}.[[count]]'),
            ]);

        $query = new Query()
            ->select(['weapon_id', 'count' => 'COUNT(*)'])
            ->from(sprintf(
                '(%s) AS {{tmp}}',
                $favWeaponQuery->createCommand()->rawSql,
            ))
            ->groupBy('{{tmp}}.[[weapon_id]]')
            ->orderBy('COUNT(*) DESC');

        $list = array_map(
            static function (mixed $row): array {
                $row = TypeHelper::array($row);
                return [TypeHelper::int($row['weapon_id']), TypeHelper::int($row['count'])];
            },
            $query->createCommand()->queryAll(),
        );
        $weapons = $this->getWeapons(array_map(static fn (array $row): int => $row[0], $list));

        return array_values(array_map(
            static fn (array $row): UserWeapon => new UserWeapon(
                weapon_id: $row[0],
                user_count: $row[1],
                weapon: $weapons[$row[0]] ?? null,
            ),
            $list,
        ));
    }

    /**
     * @param int[] $weaponIdList
     * @return array<int, Weapon>
     */
    public function getWeapons(array $weaponIdList): array
    {
        $list = Weapon::find()
            ->andWhere(['in', '{{weapon}}.[[id]]', $weaponIdList])
            ->all();
        $ret = [];
        foreach ($list as $weapon) {
            $ret[$weapon->id] = $weapon;
        }
        return $ret;
    }

    /**
     * @return list<GroupStats>
     */
    private function convertWeapons2Sub(RuleWeapons $in): array
    {
        return GroupStats::aggregate(
            $in->weapons,
            $in->player_count,
            static fn (WeaponEntry $weapon): KeyName => $weapon->subweapon,
            array_values(array_map(
                static fn (Subweapon $sub): KeyName => new KeyName($sub->key, Yii::t('app-subweapon', $sub->name)),
                Subweapon::find()->all(),
            )),
        );
    }

    /**
     * @return list<GroupStats>
     */
    private function convertWeapons2Special(RuleWeapons $in): array
    {
        return GroupStats::aggregate(
            $in->weapons,
            $in->player_count,
            static fn (WeaponEntry $weapon): KeyName => $weapon->special,
            array_values(array_map(
                static fn (Special $spe): KeyName => new KeyName($spe->key, Yii::t('app-special', $spe->name)),
                Special::find()->all(),
            )),
        );
    }
}
