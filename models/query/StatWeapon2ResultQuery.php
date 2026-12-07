<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\query;

use app\components\helpers\TypeHelper;
use app\models\Battle2FilterForm;
use app\models\StatWeapon2Result;
use app\models\Weapon2StageFilterForm;
use yii\db\ActiveQuery;

use function str_starts_with;
use function substr;

/**
 * @extends ActiveQuery<StatWeapon2Result>
 */
final class StatWeapon2ResultQuery extends ActiveQuery
{
    public function applyFilter(mixed $filter): self
    {
        if ($filter instanceof Weapon2StageFilterForm) {
            return $this->applyStageFilter($filter);
        } elseif ($filter instanceof Battle2FilterForm) {
            return $this->applyBattleFilter($filter);
        } else {
            return $this;
        }
    }

    private function applyStageFilter(Weapon2StageFilterForm $filter): self
    {
        if ($filter->hasErrors()) {
            return $this;
        }
        if (!TypeHelper::isBlank($filter->rank)) {
            $this
                ->innerJoinWith('rank.group', false)
                ->andWhere([
                    'rank_group2.key' => $filter->rank,
                ]);
        }
        if (!TypeHelper::isBlank($filter->version)) {
            $this
                ->innerJoinWith('version', false)
                ->andWhere([
                    'splatoon_version2.tag' => $filter->version,
                ]);
        }
        return $this;
    }

    private function applyBattleFilter(Battle2FilterForm $filter): self
    {
        if ($filter->hasErrors()) {
            return $this;
        }
        if (!TypeHelper::isBlank($filter->map)) {
            $this->innerJoinWith('map', false)
                ->andWhere(['map2.key' => $filter->map]);
        }
        if (!TypeHelper::isBlank($filter->rank)) {
            if (str_starts_with($filter->rank, '~')) {
                $this
                    ->innerJoinWith('rank.group', false)
                    ->andWhere(['rank_group2.key' => substr($filter->rank, 1)]);
            } else {
                $this
                    ->innerJoinWith('rank', false)
                    ->andWhere(['rank2.key' => $filter->rank]);
            }
        }
        if (!TypeHelper::isBlank($filter->weapon)) {
            if (str_starts_with($filter->weapon, '@')) {
                $this->innerJoinWith('weapon.type', false)
                    ->andWhere(['weapon_type2.key' => substr($filter->weapon, 1)]);
            } else {
                $this->innerJoinWith('weapon', false)
                    ->andWhere(['weapon2.key' => $filter->weapon]);
            }
        }
        if (!TypeHelper::isBlank($filter->term)) {
            if (str_starts_with($filter->term, 'v')) {
                $this
                    ->innerJoinWith('version', false)
                    ->andWhere(['splatoon_version2.tag' => substr($filter->term, 1)]);
            } elseif (str_starts_with($filter->term, '~v')) {
                $this
                    ->innerJoinWith('version.group', false)
                    ->andWhere(['splatoon_version_group2.tag' => substr($filter->term, 2)]);
            }
        }
        return $this;
    }
}
