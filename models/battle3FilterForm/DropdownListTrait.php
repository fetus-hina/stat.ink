<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\battle3FilterForm;

use Yii;
use app\components\helpers\TypeHelper;
use app\enums\BattleResultFilter3;
use app\models\Lobby3;
use app\models\Map3;
use app\models\Result3;
use app\models\Rule3;
use app\models\battle3FilterForm\dropdownList\PlayedWithDropdownListTrait;
use app\models\battle3FilterForm\dropdownList\TermDropdownListTrait;
use app\models\battle3FilterForm\dropdownList\WeaponDropdownListTrait;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

use function array_filter;
use function array_merge;
use function count;
use function sprintf;
use function strcmp;
use function uksort;

use const SORT_ASC;

trait DropdownListTrait
{
    use PlayedWithDropdownListTrait;
    use TermDropdownListTrait;
    use WeaponDropdownListTrait;

    /**
     * @return array{array<string, string|array<string, string>>, array<string, string>}
     */
    public function getLobbyDropdown(): array
    {
        [$list, $options] = $this->getGroupDropdown(
            Lobby3::find()
                ->innerJoinWith(['group'], true)
                ->orderBy([
                    '{{%lobby_group3}}.[[rank]]' => SORT_ASC,
                    '{{%lobby3}}.[[rank]]' => SORT_ASC,
                ])
                ->all(),
            'group',
            'app-lobby3',
            Yii::t('app-lobby3', 'Any Lobby'),
            false,
        );

        return [
            array_merge(
                [self::LOBBY_NOT_PRIVATE => Yii::t('app-lobby3', 'Except Private')],
                $list,
            ),
            $options,
        ];
    }

    /**
     * @return array{array<string, string|array<string, string>>, array<string, string>}
     */
    public function getRuleDropdown(): array
    {
        return $this->getGroupDropdown(
            Rule3::find()
                ->innerJoinWith(['group'], true)
                ->orderBy([
                    '{{%rule_group3}}.[[rank]]' => SORT_ASC,
                    '{{%rule3}}.[[rank]]' => SORT_ASC,
                ])
                ->all(),
            'group',
            'app-rule3',
            Yii::t('app-rule3', 'Any Mode'),
            false,
        );
    }

    /**
     * @return array{array<string, string>, array<string, string>}
     */
    public function getMapDropdown(): array
    {
        return $this->getSimpleDropdown(
            Map3::find()->all(),
            'app-map3',
            Yii::t('app-map3', 'Any Stage'),
            true,
        );
    }

    /**
     * @return array{array<string, string|array<string, string>>, array<string, string>}
     */
    public function getResultDropdown(): array
    {
        $order = [
            'win' => 1,
            'lose' => 3,
            'exempted_lose' => 5,
            'draw' => 7,
        ];

        $list = ArrayHelper::map(
            Result3::find()->all(),
            'key',
            static fn (Result3 $model): string => Yii::t('app-results', $model->name),
        );
        uksort($list, static function (string $a, string $b) use ($order): int {
            // どちらかがソート順に定義されていないなら、定義されていない方が後
            if (isset($order[$a]) !== isset($order[$b])) {
                return isset($order[$a]) ? -1 : 1;
            }

            return isset($order[$a])
                ? ($order[$a] <=> $order[$b] ?: strcmp($a, $b))
                : strcmp($a, $b);
        });

        // "Unknown Result" follows the group of the other virtual results, outside of it
        $list[Yii::t('app-filter', 'Advanced Options')] = ArrayHelper::map(
            array_filter(
                BattleResultFilter3::cases(),
                static fn (BattleResultFilter3 $result): bool => $result !== BattleResultFilter3::Unknown,
            ),
            static fn (BattleResultFilter3 $result): string => $result->value,
            static fn (BattleResultFilter3 $result): string => $result->label(),
        );
        $list[BattleResultFilter3::Unknown->value] = BattleResultFilter3::Unknown->label();

        return [
            $list,
            ['prompt' => Yii::t('app-filter', 'Any Result')],
        ];
    }

    /**
     * @return array{array<string, string>, array<string, string>}
     */
    public function getKnockoutDropdown(): array
    {
        return [
            [
                'yes' => Yii::t('app-results', 'Knockout'),
                'no' => Yii::t('app-results', 'Time is up'),
            ],
            [
                'prompt' => sprintf('%s / %s', Yii::t('app-results', 'Knockout'), Yii::t('app-results', 'Time')),
            ],
        ];
    }

    /**
     * @param ActiveRecord[] $models
     * @return array{array<string, array<string, string>>, array<string, string>}
     */
    private function getGroupDropdown(
        array $models,
        string $groupAttr,
        ?string $translateCatalog = 'app',
        ?string $promptText = null,
        bool $sort = true,
    ): array {
        // 使いやすい形に加工する

        /**
         * @var array<string, array{key: string, group: ActiveRecord, items: ActiveRecord[]}> $groups
         */
        $groups = [];
        foreach ($models as $model) {
            $group = TypeHelper::instanceOf(ArrayHelper::getValue($model, $groupAttr), ActiveRecord::class);
            $groupKey = TypeHelper::string($group->getAttribute('key'));
            if (!isset($groups[$groupKey])) {
                $groups[$groupKey] = [
                    'key' => $groupKey,
                    'group' => $group,
                    'items' => [],
                ];
            }
            $groups[$groupKey]['items'][] = $model;
        }

        $results = [];
        foreach ($groups as $groupInfo) {
            if (count($groupInfo['items']) < 1) {
                continue;
            }

            $group = $groupInfo['group'];
            $groupName = TypeHelper::string($group->getAttribute('name'));
            if ($translateCatalog !== null) {
                $groupName = Yii::t($translateCatalog, $groupName);
            }

            $tmp = [];
            if (count($groupInfo['items']) > 1) {
                $tmp['@' . $groupInfo['key']] = $groupName;
            }

            [$items,] = $this->getSimpleDropdown(
                $groupInfo['items'],
                $translateCatalog,
                null,
                $sort,
            );
            $tmp = array_merge($tmp, $items);

            $results[$groupName] = $tmp;
        }

        return [
            $results,
            $promptText === null ? [] : ['prompt' => $promptText],
        ];
    }

    /**
     * @param ActiveRecord[] $models
     * @return array{array<string, string>, array<string, string>}
     */
    private function getSimpleDropdown(
        array $models,
        ?string $translateCatalog = 'app',
        ?string $promptText = null,
        bool $sort = true,
    ): array {
        $list = [];
        foreach ($models as $model) {
            $name = TypeHelper::string($model->getAttribute('name'));
            $list[TypeHelper::string($model->getAttribute('key'))] = $translateCatalog === null
                ? $name
                : Yii::t($translateCatalog, $name);
        }

        return [
            $sort ? ArrayHelper::asortLocale($list) : $list,
            $promptText === null ? [] : ['prompt' => $promptText],
        ];
    }
}
