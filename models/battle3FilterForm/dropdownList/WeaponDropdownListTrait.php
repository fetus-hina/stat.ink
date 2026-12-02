<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\battle3FilterForm\dropdownList;

use Yii;
use app\models\Battle3FilterForm;
use app\models\Special3;
use app\models\Subweapon3;
use app\models\User;
use app\models\UserWeapon3;
use app\models\Weapon3;
use app\models\WeaponType3;
use yii\helpers\ArrayHelper;

use function array_merge;
use function sprintf;
use function vsprintf;

use const SORT_ASC;
use const SORT_DESC;
use const SORT_LOCALE_STRING;

trait WeaponDropdownListTrait
{
    /**
     * @return array{array<string, array<string, string>>, array<string, string>}
     */
    public function getWeaponDropdown(?User $user): array
    {
        return [
            array_merge(
                $this->getFrequentlyUsedWeaponDropdown($user),
                $this->getWeaponTypeDropdown(),
                $this->getSubweaponDropdown(),
                $this->getSpecialDropdown(),
            ),
            ['prompt' => Yii::t('app-weapon3', 'Any Weapon')],
        ];
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function getFrequentlyUsedWeaponDropdown(?User $user): array
    {
        if (!$user) {
            return [];
        }

        $list = UserWeapon3::find()
            ->with(['weapon'])
            ->andWhere(['{{%user_weapon3}}.[[user_id]]' => $user->id])
            ->orderBy([
                'battles' => SORT_DESC,
                'last_used_at' => SORT_DESC,
                'weapon_id' => SORT_DESC,
            ])
            ->limit(10)
            ->all();
        if (!$list) {
            return [];
        }

        $fmt = Yii::$app->formatter;
        $weapons = [];
        foreach ($list as $model) {
            $weapons[$model->weapon->key] = vsprintf('%s (%s)', [
                Yii::t('app-weapon3', $model->weapon->name),
                $fmt->asInteger((int)$model->battles),
            ]);
        }

        return [
            Yii::t('app', 'Favorite Weapons') => $weapons,
        ];
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function getWeaponTypeDropdown(): array
    {
        $weapons = [];
        foreach (Weapon3::find()->with(['mainweapon'])->all() as $model) {
            $weapons[$model->mainweapon->type_id][$model->key] = Yii::t('app-weapon3', $model->name);
        }

        $results = [];
        foreach (WeaponType3::find()->orderBy(['rank' => SORT_ASC])->all() as $model) {
            $results[Yii::t('app-weapon3', $model->name)] = $this->renderWeaponTypeList($model, $weapons);
        }

        return $results;
    }

    /**
     * @param array<int, array<string, string>> $weapons
     * @return array<string, string>
     */
    private function renderWeaponTypeList(WeaponType3 $type, array $weapons): array
    {
        /**
         * @var string $typeKey e.g., "@shooter"
         */
        $typeKey = sprintf('%s%s', Battle3FilterForm::PREFIX_WEAPON_TYPE, $type->key);

        return array_merge(
            [
                $typeKey => Yii::t('app-weapon3', 'All of {0}', [
                    Yii::t('app-weapon3', $type->name),
                ]),
            ],
            ArrayHelper::asortStrings(
                $weapons[$type->id] ?? [],
                SORT_LOCALE_STRING,
            ),
        );
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function getSubweaponDropdown(): array
    {
        $subs = [];
        foreach (Subweapon3::find()->all() as $model) {
            $subs[vsprintf('%s%s', [Battle3FilterForm::PREFIX_WEAPON_SUB, $model->key])] = Yii::t(
                'app-subweapon3',
                $model->name,
            );
        }

        return [
            Yii::t('app', 'Sub Weapon') => ArrayHelper::asortStrings($subs, SORT_LOCALE_STRING),
        ];
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function getSpecialDropdown(): array
    {
        $specials = [];
        foreach (Special3::find()->all() as $model) {
            $specials[vsprintf('%s%s', [Battle3FilterForm::PREFIX_WEAPON_SPECIAL, $model->key])] = Yii::t(
                'app-special3',
                $model->name,
            );
        }

        return [
            Yii::t('app', 'Special') => ArrayHelper::asortStrings($specials, SORT_LOCALE_STRING),
        ];
    }
}
