<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire;

use Yii;
use app\components\helpers\TypeHelper;
use app\components\validators\WeaponKeyValidator;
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
use function date;
use function implode;
use function range;
use function sprintf;
use function strnatcasecmp;
use function strtotime;
use function substr;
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
        if (!$form->load($_GET) || !$form->validate()) {
            $form = Yii::createObject(WeaponCompareForm::class);
        }
        // 意味のある情報がセットされていないとき、デモ用表示にする
        if (!$form->toQueryParams()) {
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
                ["@{$type->key}" => Yii::t('app-weapon', 'All of {0}', [$typeName])],
                (function (WeaponType $type): array {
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
        return array_merge(
            ...ArrayHelper::getColumn(
                WeaponType::find()->orderBy(['id' => SORT_ASC])->all(),
                fn (WeaponType $type): array => ArrayHelper::asortStrings(
                    ArrayHelper::map(
                        Weapon::find()
                            ->andWhere(['type_id' => $type->id])
                            ->andWhere('[[id]] = [[main_group_id]]')
                            ->all(),
                        fn (Weapon $weapon): string => sprintf('~%s', $weapon->key),
                        fn (Weapon $weapon): string => Yii::t('app', '{0} etc.', [
                            Yii::t('app-weapon', $weapon->name),
                        ]),
                    ),
                    SORT_NATURAL,
                ),
            ),
        );
    }

    /**
     * @return array<string, string>
     */
    public function getSubWeapon(): array
    {
        return ArrayHelper::asortStrings(
            ArrayHelper::map(
                Subweapon::find()->all(),
                fn (Subweapon $model): string => sprintf('+%s', $model->key),
                fn (Subweapon $model): string => Yii::t('app-subweapon', $model->name),
            ),
            SORT_NATURAL,
        );
    }

    /**
     * @return array<string, string>
     */
    public function getSpecialWeapon(): array
    {
        return ArrayHelper::asortStrings(
            ArrayHelper::map(
                Special::find()->all(),
                fn (Special $model): string => sprintf('*%s', $model->key),
                fn (Special $model): string => Yii::t('app-special', $model->name),
            ),
            SORT_NATURAL,
        );
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function getRules(): array
    {
        return array_merge(
            ['' => Yii::t('app-rule', 'Any Mode')],
            ArrayHelper::map(
                GameMode::find()
                    ->with(['rules'])
                    ->orderBy(['id' => SORT_ASC])
                    ->all(),
                fn (GameMode $mode): string => Yii::t('app-rule', $mode->name),
                fn (GameMode $mode): array => array_merge(
                    count($mode->rules) > 1
                        ? [
                            "@{$mode->key}" => Yii::t('app-rule', 'All of {0}', [
                                Yii::t('app-rule', $mode->name),
                            ]),
                        ]
                        : [],
                    ArrayHelper::asortStrings(
                        ArrayHelper::map(
                            $mode->rules,
                            'key',
                            fn (Rule $rule): string => Yii::t('app-rule', $rule->name),
                        ),
                        SORT_NATURAL,
                    ),
                ),
            ),
        );
    }

    /**
     * @return array{data: list<array{legend: string, data: list<array{string, float|int|null}>}>, events: list<array{string, string, string}>}
     */
    public function getData(WeaponCompareForm $form): array
    {
        $list = $this->queryData($form);
        $ret = [
            'data' => [],
            'events' => count($list) ? $this->getEventData(array_first($list), array_last($list)) : [],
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
                    function (array $row) use ($columnKey, $bColumnKey): array {
                        $battles = TypeHelper::int($row[$bColumnKey]);
                        return [
                            date('Y-m-d', TypeHelper::int(strtotime(sprintf(
                                '%04d-W%02d',
                                TypeHelper::int($row['isoyear']),
                                TypeHelper::int($row['isoweek']),
                            )))),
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
        $first = TypeHelper::int(strtotime(sprintf(
            '%04d-W%02d',
            TypeHelper::int($firstData['isoyear']),
            TypeHelper::int($firstData['isoweek']),
        )));
        $last = TypeHelper::int(strtotime(sprintf(
            '%04d-W%02d',
            TypeHelper::int($lastData['isoyear']),
            TypeHelper::int($lastData['isoweek']),
        )));

        $query = Event::find()
            ->andWhere(['between',
                'date',
                date('Y-m-d\TH:i:sO', $first),
                date('Y-m-d\TH:i:sO', $last),
            ])
            ->orderBy('[[date]] ASC');

        return array_values(array_map(fn (Event $event): array => [
            date('Y-m-d', TypeHelper::int(strtotime(date('o-\WW', TypeHelper::int(strtotime($event->date)))))),
            Yii::t('app-event', $event->name),
            $event->icon,
        ], $query->all()));
    }

    /**
     * @param string|null $weapon
     * @param string|null $rule
     */
    protected function makeLegend($weapon, $rule): string
    {
        $weaponName = (function ($key) {
            switch (substr($key ?? '', 0, 1)) {
                case WeaponKeyValidator::PREFIX_WEAPON_GROUP:
                    $type = WeaponType::findOne(['key' => substr($key, 1)]);
                    return Yii::t('app-weapon', 'All of {0}', [
                        Yii::t('app-weapon', $type->name ?? $key),
                    ]);

                case WeaponKeyValidator::PREFIX_MAIN_WEAPON:
                    $weapon = Weapon::findOne(['key' => substr($key, 1)]);
                    return Yii::t('app', '{0} etc.', [Yii::t('app-weapon', $weapon->name ?? $key)]);

                case WeaponKeyValidator::PREFIX_SUB_WEAPON:
                    $sub = Subweapon::findOne(['key' => substr($key, 1)]);
                    return Yii::t('app-subweapon', $sub->name ?? $key);

                case WeaponKeyValidator::PREFIX_SPECIAL_WEAPON:
                    $special = Special::findOne(['key' => substr($key, 1)]);
                    return Yii::t('app-special', $special->name ?? $key);

                default:
                    $weapon = Weapon::findOne(['key' => $key]);
                    return Yii::t('app-weapon', $weapon->name ?? $key ?? '');
            }
        })($weapon);

        $ruleName = (function ($key) {
            if ($key == '') {
                return '';
            }
            switch (substr($key, 0, 1)) {
                case '@':
                    $mode = GameMode::findOne(['key' => substr($key, 1)]);
                    return Yii::t('app-rule', $mode->name ?? $key);

                default:
                    $rule = Rule::findOne(['key' => $key]);
                    return Yii::t('app-rule', $rule->name ?? $key);
            }
        })($rule);

        if ($ruleName != '') {
            return sprintf('%s (%s)', $weaponName, $ruleName);
        }
        return (string)$weaponName;
    }

    /**
     * @return array<int, array<string, mixed>>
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
            if ($weapon == '') {
                continue;
            }
            switch (substr($weapon, 0, 1)) {
                case WeaponKeyValidator::PREFIX_WEAPON_GROUP:
                    $when[] = '{{weapon_type}}.[[key]] = ' . $db->quoteValue(substr($weapon, 1));
                    break;

                case WeaponKeyValidator::PREFIX_MAIN_WEAPON:
                    $when[] = '{{w_group}}.[[key]] = ' . $db->quoteValue(substr($weapon, 1));
                    break;

                case WeaponKeyValidator::PREFIX_SUB_WEAPON:
                    $when[] = '{{subweapon}}.[[key]] = ' . $db->quoteValue(substr($weapon, 1));
                    break;

                case WeaponKeyValidator::PREFIX_SPECIAL_WEAPON:
                    $when[] = '{{special}}.[[key]] = ' . $db->quoteValue(substr($weapon, 1));
                    break;

                default:
                    $when[] = '{{weapon}}.[[key]] = ' . $db->quoteValue($weapon);
                    break;
            }

            $rule = $form->{"rule{$i}"};
            if ($rule != '') {
                if (substr($rule, 0, 1) === '@') {
                    $when[] = '{{game_mode}}.[[key]] = ' . $db->quoteValue(substr($rule, 1));
                    $whenRule[] = '{{game_mode}}.[[key]] = ' . $db->quoteValue(substr($rule, 1));
                } else {
                    $when[] = '{{rule}}.[[key]] = ' . $db->quoteValue($rule);
                    $whenRule[] = '{{rule}}.[[key]] = ' . $db->quoteValue($rule);
                }
            }

            if (!$whenRule) {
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
