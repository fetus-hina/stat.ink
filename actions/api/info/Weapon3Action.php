<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\info;

use DateTimeImmutable;
use DateTimeInterface;
use Yii;
use app\models\Language;
use app\models\SalmonWeapon3;
use app\models\Special3;
use app\models\SplatoonVersion3;
use app\models\Subweapon3;
use app\models\Weapon3;
use app\models\XMatchingGroup3;
use app\models\XMatchingGroupVersion3;
use app\models\XMatchingGroupWeapon3;
use yii\base\Action;
use yii\db\Transaction;
use yii\helpers\ArrayHelper;

use function strcmp;
use function strnatcasecmp;
use function version_compare;

use const SORT_ASC;
use const SORT_DESC;

final class Weapon3Action extends Action
{
    public function run(): string
    {
        return $this->controller->render(
            'weapon3',
            Yii::$app->db->transaction(
                fn (): array => [
                    'langs' => $this->getLangs(),
                    'matchingGroups2' => $this->getMatchingGroups(
                        $this->getXMatchingGroupVersion(
                            new DateTimeImmutable('2022-12-01T00:00:00+00:00'),
                        ),
                    ),
                    'matchingGroups6' => $this->getMatchingGroups(
                        $this->getXMatchingGroupVersion(
                            new DateTimeImmutable('2023-12-01T00:00:00+00:00'),
                        ),
                    ),
                    'salmons' => $this->getSalmonWeapons(),
                    'specials' => $this->getSpecials(),
                    'subs' => $this->getSubweapons(),
                    'weapons' => $this->getWeapons(),
                ],
                Transaction::REPEATABLE_READ,
            ),
        );
    }

    /**
     * @return Language[]
     */
    private function getLangs(): array
    {
        $sysLang = Yii::$app->language;
        return ArrayHelper::sort(
            Language::find()->standard()->all(),
            static fn (Language $a, Language $b): int => ($a->lang === $sysLang ? -1 : 0)
                ?: ($b->lang === $sysLang ? 1 : 0)
                ?: strnatcasecmp($a->name, $b->name),
        );
    }

    /**
     * @return Special3[]
     */
    private function getSpecials(): array
    {
        return Special3::find()
            ->with(['special3Aliases'])
            ->orderBy(['rank' => SORT_ASC])
            ->all();
    }

    /**
     * @return Subweapon3[]
     */
    private function getSubweapons(): array
    {
        return ArrayHelper::sort(
            Subweapon3::find()->with(['subweapon3Aliases'])->all(),
            static function (Subweapon3 $a, Subweapon3 $b): int {
                $aN = Yii::t('app-subweapon3', $a->name);
                $bN = Yii::t('app-subweapon3', $b->name);
                return strnatcasecmp($aN, $bN)
                    ?: strcmp($aN, $bN)
                    ?: strnatcasecmp($a->name, $b->name)
                    ?: strcmp($a->name, $b->name);
            },
        );
    }

    /**
     * @return Weapon3[]
     */
    private function getWeapons(): array
    {
        return ArrayHelper::sort(
            Weapon3::find()
                ->with([
                    'mainweapon',
                    'mainweapon.type',
                    'salmonWeapon3',
                    'special',
                    'subweapon',
                    'weapon3Aliases',
                ])
                ->all(),
            static function (Weapon3 $a, Weapon3 $b): int {
                $aN = Yii::t('app-weapon3', $a->name);
                $bN = Yii::t('app-weapon3', $b->name);
                return $a->mainweapon->type->rank <=> $b->mainweapon->type->rank
                    ?: strnatcasecmp($aN, $bN)
                    ?: strcmp($aN, $bN)
                    ?: strnatcasecmp($a->name, $b->name)
                    ?: strcmp($a->name, $b->name);
            },
        );
    }

    /**
     * @return SalmonWeapon3[]
     */
    private function getSalmonWeapons(): array
    {
        return ArrayHelper::sort(
            SalmonWeapon3::find()
                ->with(['salmonWeapon3Aliases'])
                ->andWhere(['weapon_id' => null])
                ->all(),
            static function (SalmonWeapon3 $a, SalmonWeapon3 $b): int {
                $aN = Yii::t('app-weapon3', $a->name);
                $bN = Yii::t('app-weapon3', $b->name);
                return strnatcasecmp($aN, $bN)
                    ?: strcmp($aN, $bN)
                    ?: strnatcasecmp($a->name, $b->name)
                    ?: strcmp($a->name, $b->name);
            },
        );
    }

    /**
     * @return array<string, XMatchingGroup3>
     */
    private function getMatchingGroups(?XMatchingGroupVersion3 $version): array
    {
        if ($version === null) {
            return [];
        }

        return ArrayHelper::map(
            XMatchingGroupWeapon3::find()
                ->with(['group', 'weapon'])
                ->andWhere(['version_id' => $version->id])
                ->all(),
            'weapon.key',
            'group',
        );
    }

    private function getXMatchingGroupVersion(DateTimeInterface $t): ?XMatchingGroupVersion3
    {
        $currentGameVersion = SplatoonVersion3::find()
            ->andWhere(['<=', 'release_at', $t->format(DateTimeInterface::ATOM)])
            ->orderBy(['release_at' => SORT_DESC])
            ->limit(1)
            ->one();
        if ($currentGameVersion === null) {
            return null;
        }

        $allGroups = ArrayHelper::sort(
            XMatchingGroupVersion3::find()->all(),
            static fn (XMatchingGroupVersion3 $a, XMatchingGroupVersion3 $b): int => version_compare(
                $b->minimum_version,
                $a->minimum_version,
            ),
        );
        foreach ($allGroups as $group) {
            if (version_compare($group->minimum_version, $currentGameVersion->tag, '<=')) {
                return $group;
            }
        }

        return null;
    }
}
