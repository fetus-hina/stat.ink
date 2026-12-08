<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire;

use DateInterval;
use DateTime;
use DateTimeZone;
use Exception;
use Override;
use Throwable;
use Yii;
use app\actions\entire\weapons2\GroupStats;
use app\actions\entire\weapons2\RuleStats;
use app\actions\entire\weapons2\RuleWeapons;
use app\actions\entire\weapons2\WeaponEntry;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\PrefixedKey;
use app\components\helpers\TypeHelper;
use app\components\helpers\YearMonth;
use app\models\EntireWeapon2Form;
use app\models\Rule2;
use app\models\Special2;
use app\models\SplatoonVersion2;
use app\models\SplatoonVersionGroup2;
use app\models\StatWeapon2UseCountPerMonth;
use app\models\Subweapon2;
use app\models\Weapon2;
use yii\db\Query;
use yii\web\ViewAction as BaseAction;

use function array_first;
use function array_last;
use function array_map;
use function array_merge;
use function array_values;
use function date;
use function intval;
use function preg_match;
use function sprintf;
use function strnatcasecmp;
use function strtotime;
use function usort;

use const SORT_ASC;
use const SORT_DESC;

/**
 * @property-read list<WeaponUse> $weaponUses
 *
 * @phpstan-type WeaponUse array{
 *   date: string,
 *   battles: int,
 *   weapons: list<array{name: string, battles: int, pct: int|float|null}>,
 *   others: int,
 *   others_pct: int|float|null,
 * }
 */
final class Weapons2Action extends BaseAction
{
    /**
     * @var Subweapon2[]|null
     */
    private ?array $subweapons = null;

    /**
     * @var Special2[]|null
     */
    private ?array $specials = null;

    #[Override]
    public function run(): string
    {
        $form = Yii::createObject(['class' => EntireWeapon2Form::class]);
        $form->load(Yii::$app->request->getQueryParams()) && $form->validate();

        return $this->controller->render('weapons2', [
            'form' => $form,
            'uses' => $this->weaponUses,
            'entire' => $this->getEntireWeapons($form),
        ]);
    }

    /**
     * @return list<WeaponUse>
     */
    public function getWeaponUses(): array
    {
        $threshold = (static function (): array {
            $date = new DateTime('@' . DateTimeHelper::requestTime())
                ->setTimezone(new DateTimeZone('Asia/Tokyo'))
                ->sub(new DateInterval('P1W'));
            return [
                (int)$date->format('o'), // isoyear
                (int)$date->format('W'), // isoweek
            ];
        })();

        // 最近よく使われているブキを抽出
        $qTrend = new Query()
            ->select([
                'weapon_id',
                'battles' => 'SUM([[battles]])',
            ])
            ->from('stat_weapon2_use_count_per_week')
            ->where(['or',
                ['>', 'isoyear', $threshold[0]],
                ['and',
                    ['=', 'isoyear', $threshold[0]],
                    ['>=', 'isoweek', $threshold[1]],
                ],
            ])
            ->groupBy('weapon_id')
            ->orderBy([
                'SUM([[battles]])' => SORT_DESC,
            ])
            ->limit(15);
        $trendIds = array_map(
            static fn (mixed $row): int => TypeHelper::int(TypeHelper::array($row)['weapon_id']),
            $qTrend->all(),
        );
        if ($trendIds === []) {
            return [];
        }
        $query = new Query()
            ->select(array_merge(
                ['isoyear', 'isoweek', 'battles' => 'SUM([[battles]])'],
                (static function () use ($trendIds): array {
                    $ret = [];
                    foreach ($trendIds as $weaponId) {
                        $key = sprintf('w%d', $weaponId);
                        $ret[$key] = sprintf(
                            'SUM(CASE WHEN [[weapon_id]] = %d THEN [[battles]] ELSE 0 END)',
                            $weaponId,
                        );
                    }
                    return $ret;
                })(),
            ))
            ->from('stat_weapon2_use_count_per_week')
            ->where(['or',
                ['>', 'isoyear', 2017],
                ['and',
                    ['=', 'isoyear', 2017],
                    ['>=', 'isoweek', 31],
                ],
            ])
            ->groupBy('isoyear, isoweek')
            ->orderBy('isoyear, isoweek');
        if (($baselist = $query->all()) === []) {
            return [];
        }

        $weaponNames = [];
        foreach (Weapon2::findAll(['id' => $trendIds]) as $weapon) {
            $weaponNames[$weapon->id] = $weapon->name;
        }

        return array_values(array_map(static function (mixed $row) use ($trendIds, $weaponNames): array {
            $row = TypeHelper::array($row);
            $battles = TypeHelper::int($row['battles']);
            $w = [];
            $total = 0;
            foreach ($trendIds as $weaponId) {
                $count = TypeHelper::intOrNull($row['w' . $weaponId]) ?? 0;
                $w[] = [
                    'name' => Yii::t('app-weapon2', $weaponNames[$weaponId] ?? '?'),
                    'battles' => $count,
                    'pct' => $battles > 0 ? ($count * 100 / $battles) : null,
                ];
                $total += $count;
            }
            $date = sprintf('%04d-W%02d', TypeHelper::int($row['isoyear']), TypeHelper::int($row['isoweek']));
            return [
                'date' => date('Y-m-d', TypeHelper::int(strtotime($date))),
                'battles' => $battles,
                'weapons' => $w,
                'others' => $battles - $total,
                'others_pct' => $battles > 0 ? (($battles - $total) * 100 / $battles) : null,
            ];
        }, $baselist));
    }

    /**
     * @return list<RuleStats>
     */
    public function getEntireWeapons(EntireWeapon2Form $form): array
    {
        $rules = [];
        foreach (Rule2::find()->orderBy(['id' => SORT_ASC])->all() as $rule) {
            $weapons = $this->getEntireWeaponsByRule($rule, $form);
            $rules[] = new RuleStats(
                key: $rule->key,
                name: Yii::t('app-rule2', $rule->name),
                data: $weapons,
                sub: $this->convertWeapons2Sub($weapons),
                special: $this->convertWeapons2Special($weapons),
                type: $this->convertWeapons2Type($weapons),
                category: $this->convertWeapons2Category($weapons),
            );
        }
        return $rules;
    }

    private function getEntireWeaponsByRule(Rule2 $rule, EntireWeapon2Form $form): RuleWeapons
    {
        $columns = [
            'weapon_key' => 'MAX({{weapon2}}.[[key]])',
            'weapon_name' => 'MAX({{weapon2}}.[[name]])',
            'subweapon_key' => 'MAX({{subweapon2}}.[[key]])',
            'subweapon_name' => 'MAX({{subweapon2}}.[[name]])',
            'special_key' => 'MAX({{special2}}.[[key]])',
            'special_name' => 'MAX({{special2}}.[[name]])',
            'type_key' => 'MAX({{weapon_type2}}.[[key]])',
            'type_name' => 'MAX({{weapon_type2}}.[[name]])',
            'category_key' => 'MAX({{weapon_category2}}.[[key]])',
            'category_name' => 'MAX({{weapon_category2}}.[[name]])',
            'count' => 'SUM({{stat_weapon2_use_count_per_month}}.[[battles]])',
            'avg_kill' => sprintf(
                '(%s / NULLIF(%s, 0))',
                'SUM({{stat_weapon2_use_count_per_month}}.[[kills]])',
                'SUM({{stat_weapon2_use_count_per_month}}.[[kd_available]])',
            ),
            'sum_kill' => 'SUM({{stat_weapon2_use_count_per_month}}.[[kills]])',
            'kill_per_min' => sprintf(
                '(%s * 60.0 / NULLIF(%s, 0))',
                'SUM({{stat_weapon2_use_count_per_month}}.[[kills_with_time]])',
                'SUM({{stat_weapon2_use_count_per_month}}.[[kd_time_seconds]])',
            ),
            'avg_death' => sprintf(
                '(%s / NULLIF(%s, 0))',
                'SUM({{stat_weapon2_use_count_per_month}}.[[deaths]])',
                'SUM({{stat_weapon2_use_count_per_month}}.[[kd_available]])',
            ),
            'sum_death' => 'SUM({{stat_weapon2_use_count_per_month}}.[[deaths]])',
            'death_per_min' => sprintf(
                '(%s * 60.0 / NULLIF(%s, 0))',
                'SUM({{stat_weapon2_use_count_per_month}}.[[deaths_with_time]])',
                'SUM({{stat_weapon2_use_count_per_month}}.[[kd_time_seconds]])',
            ),
            'avg_special' => sprintf(
                '(%s / NULLIF(%s, 0))',
                'SUM({{stat_weapon2_use_count_per_month}}.[[specials]])',
                'SUM({{stat_weapon2_use_count_per_month}}.[[specials_available]])',
            ),
            'sum_special' => 'SUM({{stat_weapon2_use_count_per_month}}.[[specials]])',
            'special_per_min' => sprintf(
                '(%s * 60.0 / NULLIF(%s, 0))',
                'SUM({{stat_weapon2_use_count_per_month}}.[[specials_with_time]])',
                'SUM({{stat_weapon2_use_count_per_month}}.[[specials_time_seconds]])',
            ),
            'avg_inked' => sprintf(
                '(%s / NULLIF(%s, 0))',
                'SUM({{stat_weapon2_use_count_per_month}}.[[inked]])',
                'SUM({{stat_weapon2_use_count_per_month}}.[[inked_available]])',
            ),
            'sum_inked' => 'SUM({{stat_weapon2_use_count_per_month}}.[[inked]])',
            'inked_per_min' => sprintf(
                '(%s * 60.0 / NULLIF(%s, 0))',
                'SUM({{stat_weapon2_use_count_per_month}}.[[inked_with_time]])',
                'SUM({{stat_weapon2_use_count_per_month}}.[[inked_time_seconds]])',
            ),
            'wp' => sprintf(
                '(%s * 100.0 / NULLIF(%s, 0))',
                'SUM({{stat_weapon2_use_count_per_month}}.[[wins]])',
                'SUM({{stat_weapon2_use_count_per_month}}.[[battles]])',
            ),
            'win_count' => 'SUM({{stat_weapon2_use_count_per_month}}.[[wins]])',
        ];
        $query = StatWeapon2UseCountPerMonth::find()
            ->select($columns)
            ->innerJoinWith([
                'weapon',
                'weapon.subweapon',
                'weapon.special',
                'weapon.type',
                'weapon.type.category',
            ])
            ->andWhere(['{{stat_weapon2_use_count_per_month}}.[[rule_id]]' => $rule->id])
            ->groupBy('{{stat_weapon2_use_count_per_month}}.[[weapon_id]]');
        try {
            if ($form->hasErrors()) {
                throw new Exception();
            }
            if (!TypeHelper::isBlank($form->map)) {
                $query->innerJoinWith('map');
                $query->andWhere([
                    '{{map2}}.[[key]]' => $form->map,
                ]);
            }
            $term = TypeHelper::stringOrNull($form->term) ?? '';
            [$versionPrefix, $versionTag] = PrefixedKey::split(
                $term,
                PrefixedKey::VERSION,
                PrefixedKey::VERSION_GROUP,
            );
            // phpcs:ignore Generic.CodeAnalysis.EmptyStatement
            if ($term === '') {
                // nothing to do
            } elseif (preg_match('/^(\d{4})-(\d{2})$/', $term, $match) === 1) {
                $query->andWhere([
                    '{{stat_weapon2_use_count_per_month}}.[[year_month]]' =>
                        intval($match[1], 10) * 100 + intval($match[2], 10),
                ]);
            } elseif ($versionPrefix === PrefixedKey::VERSION) {
                if (($v1 = SplatoonVersion2::findOne(['tag' => $versionTag])) === null) {
                    throw new Exception();
                }
                $v2 = SplatoonVersion2::find()
                    ->andWhere(['>', 'released_at', $v1->released_at])
                    ->orderBy(['released_at' => SORT_ASC])
                    ->limit(1)
                    ->one();
                $query->andWhere([
                    '>=',
                    '{{stat_weapon2_use_count_per_month}}.[[year_month]]',
                    YearMonth::fromDateString($v1->released_at),
                ]);
                if ($v2 !== null) {
                    $query->andWhere([
                        '<',
                        '{{stat_weapon2_use_count_per_month}}.[[year_month]]',
                        YearMonth::fromDateString($v2->released_at),
                    ]);
                }
            } elseif ($versionPrefix === PrefixedKey::VERSION_GROUP) {
                if (($vg = SplatoonVersionGroup2::findOne(['tag' => $versionTag])) === null) {
                    throw new Exception();
                }

                $versions = SplatoonVersion2::find()
                    ->andWhere(['group_id' => $vg->id])
                    ->orderBy(['released_at' => SORT_ASC])
                    ->all();
                if ($versions === []) {
                    throw new Exception();
                }
                $v1 = array_first($versions);
                $v2 = array_last($versions);
                $v3 = SplatoonVersion2::find()
                    ->andWhere(['>', 'released_at', $v2->released_at])
                    ->orderBy(['released_at' => SORT_ASC])
                    ->limit(1)
                    ->one();
                $query->andWhere([
                    '>=',
                    '{{stat_weapon2_use_count_per_month}}.[[year_month]]',
                    YearMonth::fromDateString($v1->released_at),
                ]);
                if ($v3 !== null) {
                    $query->andWhere([
                        '<',
                        '{{stat_weapon2_use_count_per_month}}.[[year_month]]',
                        YearMonth::fromDateString($v3->released_at),
                    ]);
                }
            } else {
                throw new Exception();
            }
        } catch (Throwable $e) {
            $query->andWhere('0 = 1');
        }

        $totalPlayers = 0;
        $list = array_map(
            static function (mixed $model) use (&$totalPlayers): WeaponEntry {
                $model = TypeHelper::array($model);
                $count = self::toInt($model['count']);
                $totalPlayers += $count;
                $avgKill = self::toFloat($model['avg_kill']);
                $avgDeath = self::toFloat($model['avg_death']);
                return new WeaponEntry(
                    key: TypeHelper::string($model['weapon_key']),
                    name: Yii::t('app-weapon2', TypeHelper::string($model['weapon_name'])),
                    subweapon: new KeyName(
                        TypeHelper::string($model['subweapon_key']),
                        Yii::t('app-subweapon2', TypeHelper::string($model['subweapon_name'])),
                    ),
                    special: new KeyName(
                        TypeHelper::string($model['special_key']),
                        Yii::t('app-special2', TypeHelper::string($model['special_name'])),
                    ),
                    type: new KeyName(
                        TypeHelper::string($model['type_key']),
                        Yii::t('app-weapon2', TypeHelper::string($model['type_name'])),
                    ),
                    category: new KeyName(
                        TypeHelper::string($model['category_key']),
                        Yii::t('app-weapon2', TypeHelper::string($model['category_name'])),
                    ),
                    count: $count,
                    avg_kill: $avgKill,
                    sum_kill: self::toInt($model['sum_kill']),
                    kill_per_min: self::toFloat($model['kill_per_min']),
                    avg_death: $avgDeath,
                    sum_death: self::toInt($model['sum_death']),
                    death_per_min: self::toFloat($model['death_per_min']),
                    kill_ratio: $avgDeath === 0.0
                        ? ($avgKill === 0.0 ? null : 99.99)
                        : $avgKill / $avgDeath,
                    wp: self::toFloat($model['wp']),
                    win_count: self::toInt($model['win_count']),
                    avg_inked: self::toFloat($model['avg_inked']),
                    inked_per_min: self::toFloat($model['inked_per_min']),
                    avg_special: self::toFloat($model['avg_special']),
                    special_per_min: self::toFloat($model['special_per_min']),
                    sum_special: self::toInt($model['sum_special']),
                    ink_performance: WeaponEntry::inkPerformance(self::toFloat($model['avg_inked']), $avgDeath),
                );
            },
            $query->createCommand()->queryAll(),
        );

        usort(
            $list,
            static fn (WeaponEntry $a, WeaponEntry $b): int => $b->count <=> $a->count
                ?: $b->wp <=> $a->wp
                ?: $b->avg_kill <=> $a->avg_kill
                ?: $b->avg_death <=> $a->avg_death
                ?: strnatcasecmp($a->name, $b->name),
        );

        return new RuleWeapons(
            player_count: $totalPlayers,
            weapons: $list,
        );
    }

    /**
     * Reads an integer column as the (int) cast did, with null as 0
     */
    private static function toInt(mixed $value): int
    {
        return TypeHelper::intOrNull($value) ?? 0;
    }

    /**
     * Reads a numeric column as the (float) cast did, with null as 0.0
     */
    private static function toFloat(mixed $value): float
    {
        return TypeHelper::floatOrNull($value) ?? 0.0;
    }

    /**
     * @param int[] $weaponIdList
     * @return array<int, Weapon2>
     */
    public function getWeapons(array $weaponIdList): array
    {
        $list = Weapon2::find()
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
        $this->subweapons ??= Subweapon2::find()->all();

        return GroupStats::aggregate(
            $in->weapons,
            $in->player_count,
            static fn (WeaponEntry $weapon): KeyName => $weapon->subweapon,
            array_map(
                static fn (Subweapon2 $sub): KeyName => new KeyName($sub->key, Yii::t('app-subweapon2', $sub->name)),
                array_values($this->subweapons),
            ),
        );
    }

    /**
     * @return list<GroupStats>
     */
    private function convertWeapons2Special(RuleWeapons $in): array
    {
        $this->specials ??= Special2::find()->all();

        return GroupStats::aggregate(
            $in->weapons,
            $in->player_count,
            static fn (WeaponEntry $weapon): KeyName => $weapon->special,
            array_map(
                static fn (Special2 $spe): KeyName => new KeyName($spe->key, Yii::t('app-special2', $spe->name)),
                array_values($this->specials),
            ),
        );
    }

    /**
     * @return list<GroupStats>
     */
    private function convertWeapons2Type(RuleWeapons $in): array
    {
        return GroupStats::aggregate(
            $in->weapons,
            $in->player_count,
            static fn (WeaponEntry $weapon): KeyName => $weapon->type,
        );
    }

    /**
     * @return list<GroupStats>
     */
    private function convertWeapons2Category(RuleWeapons $in): array
    {
        return GroupStats::aggregate(
            $in->weapons,
            $in->player_count,
            static fn (WeaponEntry $weapon): KeyName => $weapon->category,
        );
    }
}
