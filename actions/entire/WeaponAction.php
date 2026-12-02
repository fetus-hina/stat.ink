<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

namespace app\actions\entire;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\Map;
use app\models\Rule;
use app\models\StatWeaponKDWinRate;
use app\models\StatWeaponKillDeath;
use app\models\Weapon;
use app\models\WeaponType;
use yii\base\Action;
use yii\db\Query;
use yii\helpers\ArrayHelper;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function array_map;
use function array_values;
use function array_walk;
use function date;
use function is_scalar;
use function sprintf;
use function strnatcasecmp;
use function strtotime;
use function usort;

use const SORT_ASC;
use const SORT_NATURAL;

/**
 * @property-read list<array{kill: int, death: int, battle: int, win: int}> $killDeath
 * @property-read list<array{key: string, name: string}> $maps
 * @property-read array<string, array{battle: int, win: int}> $mapWinPercentage
 * @property-read Rule[] $rules
 * @property-read list<array{date: string, battles: int, use_pct: float|int, win_pct: float|int}> $useCount
 * @property-read array<string, array<string, string>> $weapons
 */
final class WeaponAction extends Action
{
    private ?Weapon $weapon = null;
    private ?Rule $rule = null;

    #[Override]
    public function init(): void
    {
        parent::init();

        $key = Yii::$app->request->get('weapon');
        if (is_scalar($key)) {
            $this->weapon = Weapon::findOne(['key' => $key]);
        }
        if (!$this->weapon) {
            throw new NotFoundHttpException(
                Yii::t('yii', 'Page not found.'),
            );
        }

        $key = Yii::$app->request->get('rule');
        if ($key !== '' && $key !== null && is_scalar($key)) {
            $this->rule = Rule::findOne(['key' => $key]);
            if (!$this->rule) {
                throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
            }
        }
    }

    /**
     * @return string|Response
     */
    public function run()
    {
        if (!$this->rule) {
            return TypeHelper::instanceOf($this->controller, Controller::class)->redirect(['entire/weapon',
                'weapon' => $this->weapon?->key,
                'rule' => 'nawabari',
            ]);
        }

        return $this->controller->render('weapon', [
            'weapons' => $this->weapons,
            'weapon' => $this->weapon,
            'rules' => $this->rules,
            'rule' => $this->rule,
            'maps' => $this->maps,
            'killDeath' => $this->killDeath,
            'mapWP' => $this->mapWinPercentage,
            'useCount' => $this->useCount,
        ]);
    }

    /**
     * @return Rule[]
     */
    public function getRules(): array
    {
        $list = Rule::find()->with('mode')->all();
        array_walk($list, function ($a) {
            $a->name = Yii::t('app-rule', $a->name);
        });
        usort($list, function ($a, $b) {
            if ($a->mode_id !== $b->mode_id) {
                return $a->mode->key === 'regular' ? -1 : 1;
            }
            return strnatcasecmp($a->name, $b->name);
        });
        return $list;
    }

    /**
     * @return list<array{kill: int, death: int, battle: int, win: int}>
     */
    public function getKillDeath(): array
    {
        $tmp = StatWeaponKillDeath::find()
            ->andWhere([
                'weapon_id' => $this->weapon?->id,
                'rule_id' => $this->rule?->id,
            ])
            ->orderBy('kill, death')
            ->asArray()
            ->all();
        return array_values(array_map(
            fn (array $a): array => [
                'kill' => TypeHelper::int($a['kill']),
                'death' => TypeHelper::int($a['death']),
                'battle' => TypeHelper::int($a['battle']),
                'win' => TypeHelper::int($a['win']),
            ],
            $tmp,
        ));
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function getWeapons(): array
    {
        return ArrayHelper::map(
            WeaponType::find()->orderBy(['id' => SORT_ASC])->all(),
            fn (WeaponType $type): string => Yii::t('app-weapon', $type->name),
            fn (WeaponType $type): array => ArrayHelper::asortStrings(
                ArrayHelper::map(
                    Weapon::find()->andWhere(['type_id' => $type->id])->all(),
                    'key',
                    fn (Weapon $model): string => Yii::t('app-weapon', $model->name),
                ),
                SORT_NATURAL,
            ),
        );
    }

    /**
     * @return list<array{key: string, name: string}>
     */
    public function getMaps(): array
    {
        $ret = array_map(
            fn (Map $row): array => [
                'key' => $row->key,
                'name' => Yii::t('app-map', $row->name),
            ],
            Map::find()->all(),
        );
        usort($ret, fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));
        return $ret;
    }

    /**
     * @return array<string, array{battle: int, win: int}>
     */
    public function getMapWinPercentage(): array
    {
        $table = StatWeaponKDWinRate::tableName();
        $map = Map::tableName();
        $query = new Query()
            ->select([
                'map' => "MAX({{{$map}}}.[[key]])",
                'battle' => "SUM({{{$table}}}.[[battle_count]])",
                'win' => "SUM({{{$table}}}.[[win_count]])",
            ])
            ->from($table)
            ->innerJoin($map, "{{{$table}}}.[[map_id]] = {{{$map}}}.[[id]]")
            ->andWhere([
                "{{{$table}}}.[[rule_id]]" => $this->rule?->id,
                "{{{$table}}}.[[weapon_id]]" => $this->weapon?->id,
            ])
            ->groupBy("{{{$table}}}.[[map_id]]");
        $results = [];
        foreach ($query->createCommand()->queryAll() as $row) {
            $results[TypeHelper::string($row['map'])] = [
                'battle' => TypeHelper::int($row['battle']),
                'win' => TypeHelper::int($row['win']),
            ];
        }

        return $results;
    }

    /**
     * @return list<array{date: string, battles: int, use_pct: float|int, win_pct: float|int}>
     */
    public function getUseCount(): array
    {
        $weaponId = (int)$this->weapon?->id;
        $query = new Query()
            ->select([
                'isoyear' => 'isoyear',
                'isoweek' => 'isoweek',
                'all_battles' => 'SUM([[battles]])',
                'battles' => "SUM(CASE WHEN [[weapon_id]] = {$weaponId} THEN [[battles]] ELSE 0 END)",
                'wins' => "SUM(CASE WHEN [[weapon_id]] = {$weaponId} THEN [[wins]] ELSE 0 END)",
            ])
            ->from('stat_weapon_use_count_per_week')
            ->where(['and',
                ['rule_id' => $this->rule?->id],
                ['or',
                    ['>', 'isoyear', 2015],
                    ['and',
                        ['=', 'isoyear', 2015],
                        ['>=', 'isoweek', 46],
                    ],
                ],
                ['<', 'isoyear', 2018],
            ])
            ->groupBy('isoyear, isoweek')
            ->having(['>', 'SUM([[battles]])', 0])
            ->orderBy('isoyear, isoweek');
        $results = [];
        foreach ($query->createCommand()->queryAll() as $row) {
            $allBattles = TypeHelper::int($row['all_battles']);
            $battles = TypeHelper::int($row['battles']);
            $wins = TypeHelper::int($row['wins']);
            $results[] = [
                'date' => date('Y-m-d', TypeHelper::int(strtotime(sprintf(
                    '%04d-W%02d',
                    TypeHelper::int($row['isoyear']),
                    TypeHelper::int($row['isoweek']),
                )))),
                'battles' => $allBattles,
                'use_pct' => $battles / $allBattles * 100,
                'win_pct' => $battles > 0 ? $wins / $battles * 100 : 0,
            ];
        }

        return $results;
    }
}
