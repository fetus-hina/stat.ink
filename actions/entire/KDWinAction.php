<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire;

use Override;
use Yii;
use app\actions\entire\kdWin\KDWinGrid;
use app\actions\entire\kdWin\RuleKDWin;
use app\components\helpers\PrefixedKey;
use app\components\helpers\TypeHelper;
use app\models\BattleFilterForm;
use app\models\GameMode;
use app\models\Map;
use app\models\Rule;
use app\models\StatWeaponKDWinRate;
use app\models\WeaponType;
use yii\db\Query;
use yii\web\ViewAction as BaseAction;

use function array_map;
use function array_merge;
use function asort;
use function strcmp;
use function usort;

/**
 * @property-read array<string, string> $maps
 * @property-read array<string, string|array<string, string>> $weapons
 */
final class KDWinAction extends BaseAction
{
    public const int KD_LIMIT = 16;

    #[Override]
    public function run(): string
    {
        $filter = new BattleFilterForm();
        $filter->load(Yii::$app->request->getQueryParams());
        $filter->validate();

        $data = [];
        $modes = GameMode::find()->orderBy('id')->all();
        foreach ($modes as $mode) {
            $tmpData = [];
            foreach ($mode->rules as $rule) {
                $tmpData[] = new RuleKDWin(
                    key: $rule->key,
                    name: Yii::t('app-rule', $rule->name),
                    data: $this->makeData($rule, $filter),
                );
            }
            usort($tmpData, static fn (RuleKDWin $a, RuleKDWin $b): int => strcmp($a->name, $b->name));
            $data = array_merge($data, $tmpData);
        }

        return $this->controller->render('kd-win', [
            'rules' => $data,
            'maps' => $this->maps,
            'weapons' => $this->weapons,
            'filter' => $filter,
        ]);
    }

    /**
     * @return array<int, array<int, array{battle: int, win: int}>> indexed by kills, then by deaths
     */
    private function makeData(Rule $rule, BattleFilterForm $filter): array
    {
        return KDWinGrid::build(
            array_map(
                static fn (array $row): array => [
                    'kill' => TypeHelper::int($row['kill']),
                    'death' => TypeHelper::int($row['death']),
                    'battle' => TypeHelper::int($row['count']),
                    'win' => TypeHelper::int($row['win']),
                ],
                $this->query($rule, $filter),
            ),
            static::KD_LIMIT,
        );
    }

    /**
     * @return array<array<string, mixed>>
     */
    private function query(Rule $rule, BattleFilterForm $filter): array
    {
        $t = StatWeaponKDWinRate::tableName();
        $query = new Query()
            ->select([
                'kill' => "{{{$t}}}.[[kill]]",
                'death' => "{{{$t}}}.[[death]]",
                'count' => "SUM({{{$t}}}.[[battle_count]])",
                'win' => "SUM({{{$t}}}.[[win_count]])",
            ])
            ->from($t)
            ->andWhere(["{{{$t}}}.[[rule_id]]" => $rule->id])
            ->groupBy(["{{{$t}}}.[[kill]]", "{{{$t}}}.[[death]]"]);

        if (!$filter->hasErrors()) {
            if (!TypeHelper::isBlank($filter->map)) {
                $query->innerJoin('map', "{{{$t}}}.[[map_id]] = {{map}}.[[id]]")
                    ->andWhere(['{{map}}.[[key]]' => $filter->map]);
            }
            if (!TypeHelper::isBlank($filter->weapon)) {
                $query->innerJoin('weapon', "{{{$t}}}.[[weapon_id]] = {{weapon}}.[[id]]");
                // The main weapon (~) has no filter here, and its value matches no weapon key
                [$prefix, $key] = PrefixedKey::split(
                    $filter->weapon,
                    PrefixedKey::WEAPON_TYPE,
                    PrefixedKey::SUB_WEAPON,
                    PrefixedKey::SPECIAL_WEAPON,
                );
                switch ($prefix) {
                    default:
                        $query->andWhere(['{{weapon}}.[[key]]' => $key]);
                        break;

                    case PrefixedKey::WEAPON_TYPE:
                        $query
                            ->innerJoin(
                                'weapon_type',
                                '{{weapon}}.[[type_id]] = {{weapon_type}}.[[id]]',
                            )
                            ->andWhere([
                                '{{weapon_type}}.[[key]]' => $key,
                            ]);
                        break;

                    case PrefixedKey::SUB_WEAPON:
                        $query
                            ->innerJoin(
                                'subweapon',
                                '{{weapon}}.[[subweapon_id]] = {{subweapon}}.[[id]]',
                            )
                            ->andWhere([
                                '{{subweapon}}.[[key]]' => $key,
                            ]);
                        break;

                    case PrefixedKey::SPECIAL_WEAPON:
                        $query
                            ->innerJoin(
                                'special',
                                '{{weapon}}.[[special_id]] = {{special}}.[[id]]',
                            )
                            ->andWhere([
                                '{{special}}.[[key]]' => $key,
                            ]);
                        break;
                }
            }
        }
        return $query->all();
    }

    /**
     * @return array<string, string>
     */
    public function getMaps(): array
    {
        $ret = [];
        foreach (Map::find()->all() as $map) {
            $ret[$map->key] = Yii::t('app-map', $map->name);
        }
        asort($ret);
        return array_merge(
            ['' => Yii::t('app-map', 'Any Stage')],
            $ret,
        );
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function getWeapons(): array
    {
        $ret = [
            '' => Yii::t('app-weapon', 'Any Weapon'),
        ];
        foreach (WeaponType::find()->orderBy('id ASC')->all() as $type) {
            $ret[Yii::t('app-weapon', $type->name)] = array_merge(
                [
                    PrefixedKey::join(PrefixedKey::WEAPON_TYPE, $type->key) => Yii::t('app-weapon', 'All of {0}', [
                        Yii::t('app-weapon', $type->name),
                    ]),
                ],
                (static function () use ($type): array {
                    $list = [];
                    foreach ($type->weapons as $weapon) {
                        $list[$weapon->key] = Yii::t('app-weapon', $weapon->name);
                    }
                    asort($list);
                    return $list;
                })(),
            );
        }
        return $ret;
    }
}
