<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\query;

use app\components\helpers\PrefixedKey;
use app\components\helpers\TypeHelper;
use app\models\Battle2FilterForm;
use app\models\StatWeapon2Result;
use app\models\Weapon2StageFilterForm;
use yii\db\ActiveQuery;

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
            [$prefix, $key] = PrefixedKey::split($filter->rank, PrefixedKey::RANK_GROUP);
            if ($prefix === PrefixedKey::RANK_GROUP) {
                $this
                    ->innerJoinWith('rank.group', false)
                    ->andWhere(['rank_group2.key' => $key]);
            } else {
                $this
                    ->innerJoinWith('rank', false)
                    ->andWhere(['rank2.key' => $key]);
            }
        }
        if (!TypeHelper::isBlank($filter->weapon)) {
            [$prefix, $key] = PrefixedKey::split($filter->weapon, PrefixedKey::WEAPON_TYPE);
            if ($prefix === PrefixedKey::WEAPON_TYPE) {
                $this->innerJoinWith('weapon.type', false)
                    ->andWhere(['weapon_type2.key' => $key]);
            } else {
                $this->innerJoinWith('weapon', false)
                    ->andWhere(['weapon2.key' => $key]);
            }
        }
        if (!TypeHelper::isBlank($filter->term)) {
            [$prefix, $tag] = PrefixedKey::split($filter->term, PrefixedKey::VERSION, PrefixedKey::VERSION_GROUP);
            if ($prefix === PrefixedKey::VERSION) {
                $this
                    ->innerJoinWith('version', false)
                    ->andWhere(['splatoon_version2.tag' => $tag]);
            } elseif ($prefix === PrefixedKey::VERSION_GROUP) {
                $this
                    ->innerJoinWith('version.group', false)
                    ->andWhere(['splatoon_version_group2.tag' => $tag]);
            }
        }
        return $this;
    }
}
