<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire;

use DateTimeImmutable;
use DateTimeZone;
use Yii;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\PrefixedKey;
use app\components\helpers\TypeHelper;
use app\models\Event;
use app\models\GameMode;
use app\models\Rule;
use app\models\Special;
use app\models\Subweapon;
use app\models\Weapon;
use app\models\WeaponCompareForm;
use app\models\WeaponType;
use yii\base\Action;
use yii\db\Query;
use yii\helpers\ArrayHelper;

use function array_first;
use function array_last;
use function array_map;
use function array_merge;
use function array_values;
use function count;
use function implode;
use function range;
use function sprintf;
use function strnatcasecmp;
use function uasort;

use const SORT_ASC;
use const SORT_NATURAL;

/**
 * @property-read array<string, string|array<string, string>> $rules
 * @property-read array<string, string|array<string, string>> $weapons
 */
final class WeaponsUseAction extends Action
{
    public function run(): string
    {
        $form = Yii::createObject(WeaponCompareForm::class);
        if (!$form->load(Yii::$app->request->getQueryParams()) || !$form->validate()) {
            $form = Yii::createObject(WeaponCompareForm::class);
        }
        // 意味のある情報がセットされていないとき、デモ用表示にする
        if ($form->toQueryParams() === []) {
            $form->weapon1 = '@shooter';
            $form->weapon2 = '@roller';
            $form->weapon3 = '@charger';
            $form->weapon4 = '@slosher';
            $form->weapon5 = '@splatling';
        }

        return $this->controller->render('weapons-use', [
            'form' => $form,
            'weapons' => $this->weapons,
            'rules' => $this->rules,
            'data' => $this->getData($form),
        ]);
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function getWeapons(): array
    {
        return array_merge(
            ['' => '-'],
            $this->getWeaponGroups(),
            [
                Yii::t('app', 'Main Weapon') => $this->getMainWeapon(),
                Yii::t('app', 'Sub Weapon') => $this->getSubWeapon(),
                Yii::t('app', 'Special') => $this->getSpecialWeapon(),
            ],
        );
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function getWeaponGroups(): array
    {
        $ret = [];
        foreach (WeaponType::find()->orderBy('[[id]] ASC')->all() as $type) {
            $typeName = Yii::t('app-weapon', $type->name);
            $ret[$typeName] = array_merge(
                [
                    PrefixedKey::join(PrefixedKey::WEAPON_TYPE, $type->key) => Yii::t('app-weapon', 'All of {0}', [$typeName]),
                ],
                (static function (WeaponType $type): array {
                    $ret = [];
                    foreach ($type->weapons as $weapon) {
                        $ret[$weapon->key] = Yii::t('app-weapon', $weapon->name);
                    }
                    uasort($ret, strnatcasecmp(...));
                    return $ret;
                })($type),
            );
        }
        return $ret;
    }

    /**
     * @return array<string, string>
     */
    public function getMainWeapon(): array
    {
        $results = [];
        foreach (WeaponType::find()->orderBy(['id' => SORT_ASC])->all() as $type) {
            $weapons = [];
            $models = Weapon::find()
                ->andWhere(['type_id' => $type->id])
                ->andWhere('[[id]] = [[main_group_id]]')
                ->all();
            foreach ($models as $weapon) {
                $weapons[PrefixedKey::join(PrefixedKey::MAIN_WEAPON, $weapon->key)] = Yii::t('app', '{0} etc.', [
                    Yii::t('app-weapon', $weapon->name),
                ]);
            }
            $results = array_merge($results, ArrayHelper::asortStrings($weapons, SORT_NATURAL));
        }

        return $results;
    }

    /**
     * @return array<string, string>
     */
    public function getSubWeapon(): array
    {
        $results = [];
        foreach (Subweapon::find()->all() as $model) {
            $results[PrefixedKey::join(PrefixedKey::SUB_WEAPON, $model->key)] = Yii::t('app-subweapon', $model->name);
        }

        return ArrayHelper::asortStrings($results, SORT_NATURAL);
    }

    /**
     * @return array<string, string>
     */
    public function getSpecialWeapon(): array
    {
        $results = [];
        foreach (Special::find()->all() as $model) {
            $results[PrefixedKey::join(PrefixedKey::SPECIAL_WEAPON, $model->key)] = Yii::t('app-special', $model->name);
        }

        return ArrayHelper::asortStrings($results, SORT_NATURAL);
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function getRules(): array
    {
        $results = ['' => Yii::t('app-rule', 'Any Mode')];
        $modes = GameMode::find()
            ->with(['rules'])
            ->orderBy(['id' => SORT_ASC])
            ->all();
        foreach ($modes as $mode) {
            $rules = [];
            foreach ($mode->rules as $rule) {
                $rules[$rule->key] = Yii::t('app-rule', $rule->name);
            }
            $results[Yii::t('app-rule', $mode->name)] = array_merge(
                count($mode->rules) > 1
                    ? [
                        PrefixedKey::join(PrefixedKey::GAME_MODE, $mode->key) => Yii::t('app-rule', 'All of {0}', [
                            Yii::t('app-rule', $mode->name),
                        ]),
                    ]
                    : [],
                ArrayHelper::asortStrings($rules, SORT_NATURAL),
            );
        }

        return $results;
    }

    /**
     * @return array{data: list<array{legend: string, data: list<array{string, float|int|null}>}>, events: list<array{string, string, string}>}
     */
    public function getData(WeaponCompareForm $form): array
    {
        $list = $this->queryData($form);
        $ret = [
            'data' => [],
            'events' => count($list) !== 0 ? $this->getEventData(array_first($list), array_last($list)) : [],
        ];
        foreach (range(1, WeaponCompareForm::NUMBER) as $i) {
            $columnKey = "w{$i}";
            $bColumnKey = "b{$i}";
            if (!isset($list[0][$columnKey])) {
                continue;
            }
            $ret['data'][] = [
                'legend' => $this->makeLegend($form->{"weapon{$i}"}, $form->{"rule{$i}"}),
                'data' => array_values(array_map(
                    static function (array $row) use ($columnKey, $bColumnKey): array {
                        $battles = TypeHelper::int($row[$bColumnKey]);
                        return [
                            DateTimeHelper::isoWeekStart(
                                TypeHelper::int($row['isoyear']),
                                TypeHelper::int($row['isoweek']),
                            )->format('Y-m-d'),
                            $battles > 0 ? TypeHelper::int($row[$columnKey]) * 100 / $battles : null,
                        ];
                    },
                    $list,
                )),
            ];
        }
        return $ret;
    }

    /**
     * @param array<string, mixed> $firstData
     * @param array<string, mixed> $lastData
     * @return list<array{string, string, string}>
     */
    protected function getEventData(array $firstData, array $lastData): array
    {
        $first = DateTimeHelper::isoWeekStart(
            TypeHelper::int($firstData['isoyear']),
            TypeHelper::int($firstData['isoweek']),
        );
        $last = DateTimeHelper::isoWeekStart(
            TypeHelper::int($lastData['isoyear']),
            TypeHelper::int($lastData['isoweek']),
        );

        $query = Event::find()
            ->andWhere(['between',
                'date',
                $first->format('Y-m-d\TH:i:sO'),
                $last->format('Y-m-d\TH:i:sO'),
            ])
            ->orderBy('[[date]] ASC');

        return array_values(array_map(
            static function (Event $event): array {
                $date = new DateTimeImmutable($event->date)
                    ->setTimezone(new DateTimeZone(Yii::$app->timeZone));
                return [
                    DateTimeHelper::isoWeekStart((int)$date->format('o'), (int)$date->format('W'))->format('Y-m-d'),
                    Yii::t('app-event', $event->name),
                    $event->icon,
                ];
            },
            $query->all(),
        ));
    }

    protected function makeLegend(?string $weapon, ?string $rule): string
    {
        $weaponName = (static function (string $value): string {
            [$prefix, $key] = PrefixedKey::split($value, ...PrefixedKey::WEAPON_PREFIXES);
            switch ($prefix) {
                case PrefixedKey::WEAPON_TYPE:
                    $type = WeaponType::findOne(['key' => $key]);
                    return Yii::t('app-weapon', 'All of {0}', [
                        Yii::t('app-weapon', $type->name ?? $value),
                    ]);

                case PrefixedKey::MAIN_WEAPON:
                    $weapon = Weapon::findOne(['key' => $key]);
                    return Yii::t('app', '{0} etc.', [Yii::t('app-weapon', $weapon->name ?? $value)]);

                case PrefixedKey::SUB_WEAPON:
                    $sub = Subweapon::findOne(['key' => $key]);
                    return Yii::t('app-subweapon', $sub->name ?? $value);

                case PrefixedKey::SPECIAL_WEAPON:
                    $special = Special::findOne(['key' => $key]);
                    return Yii::t('app-special', $special->name ?? $value);

                default:
                    $weapon = Weapon::findOne(['key' => $key]);
                    return Yii::t('app-weapon', $weapon->name ?? $value);
            }
        })($weapon ?? '');

        $ruleName = (static function (string $value): string {
            if ($value === '') {
                return '';
            }

            [$prefix, $key] = PrefixedKey::split($value, PrefixedKey::GAME_MODE);
            if ($prefix === PrefixedKey::GAME_MODE) {
                $mode = GameMode::findOne(['key' => $key]);
                return Yii::t('app-rule', $mode->name ?? $value);
            }

            $rule = Rule::findOne(['key' => $key]);
            return Yii::t('app-rule', $rule->name ?? $value);
        })($rule ?? '');

        if ($ruleName !== '') {
            return sprintf('%s (%s)', $weaponName, $ruleName);
        }
        return $weaponName;
    }

    /**
     * @return array<array<string, mixed>>
     */
    protected function queryData(WeaponCompareForm $form): array
    {
        $db = Yii::$app->db;
        $query = new Query()
            ->select([
                'isoyear' => '{{stat}}.[[isoyear]]',
                'isoweek' => '{{stat}}.[[isoweek]]',
                'battles' => 'SUM({{stat}}.[[battles]])',
            ])
            ->from('stat_weapon_use_count_per_week stat')
            ->innerJoin('rule', 'stat.rule_id = rule.id')
            ->innerJoin('game_mode', 'rule.mode_id = game_mode.id')
            ->innerJoin('weapon', 'stat.weapon_id = weapon.id')
            ->innerJoin('weapon_type', 'weapon.type_id = weapon_type.id')
            ->innerJoin('subweapon', 'weapon.subweapon_id = subweapon.id')
            ->innerJoin('special', 'weapon.special_id = special.id')
            ->innerJoin('weapon w_group', 'weapon.main_group_id = w_group.id')
            ->where(['or',
                ['>', '{{stat}}.[[isoyear]]', 2015],
                ['and',
                    ['=', '{{stat}}.[[isoyear]]', 2015],
                    ['>=', '{{stat}}.[[isoweek]]', 46],
                ],
            ])
            ->andWhere(['<', '{{stat}}.[[isoyear]]', 2018])
            ->groupBy('{{stat}}.[[isoyear]], {{stat}}.[[isoweek]]')
            ->orderBy('{{stat}}.[[isoyear]], {{stat}}.[[isoweek]]');
        foreach (range(1, WeaponCompareForm::NUMBER) as $i) {
            $when = [];
            $whenRule = [];
            $weapon = $form->{"weapon{$i}"};
            if (TypeHelper::isBlank($weapon)) {
                continue;
            }
            [$prefix, $key] = PrefixedKey::split($weapon, ...PrefixedKey::WEAPON_PREFIXES);
            switch ($prefix) {
                case PrefixedKey::WEAPON_TYPE:
                    $when[] = '{{weapon_type}}.[[key]] = ' . $db->quoteValue($key);
                    break;

                case PrefixedKey::MAIN_WEAPON:
                    $when[] = '{{w_group}}.[[key]] = ' . $db->quoteValue($key);
                    break;

                case PrefixedKey::SUB_WEAPON:
                    $when[] = '{{subweapon}}.[[key]] = ' . $db->quoteValue($key);
                    break;

                case PrefixedKey::SPECIAL_WEAPON:
                    $when[] = '{{special}}.[[key]] = ' . $db->quoteValue($key);
                    break;

                default:
                    $when[] = '{{weapon}}.[[key]] = ' . $db->quoteValue($key);
                    break;
            }

            $rule = $form->{"rule{$i}"};
            if (!TypeHelper::isBlank($rule)) {
                [$prefix, $key] = PrefixedKey::split($rule, PrefixedKey::GAME_MODE);
                $condition = ($prefix === PrefixedKey::GAME_MODE ? '{{game_mode}}' : '{{rule}}') . '.[[key]] = ' . $db->quoteValue($key);
                $when[] = $condition;
                $whenRule[] = $condition;
            }

            if ($whenRule === []) {
                $whenRule[] = '1 = 1';
            }
            $query->select['w' . $i] = sprintf(
                'SUM(CASE WHEN (%s) THEN {{stat}}.[[battles]] ELSE 0 END)',
                implode(' AND ', $when),
            );
            $query->select['b' . $i] = sprintf(
                'SUM(CASE WHEN (%s) THEN {{stat}}.[[battles]] ELSE 0 END)',
                implode(' AND ', $whenRule),
            );
        }
        return $query->all();
    }
}
