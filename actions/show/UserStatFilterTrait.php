<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show;

use app\components\helpers\PrefixedKey;
use app\components\helpers\TypeHelper;
use app\models\BattleFilterForm;
use app\models\Weapon;
use app\models\query\BattleQuery;
use yii\db\Query;

use function trim;

trait UserStatFilterTrait
{
    public function filter(Query $query, BattleFilterForm $filter): static
    {
        return $this
            ->filterByLobby($query, $filter->lobby)
            ->filterByRule($query, $filter->rule)
            ->filterByMap($query, $filter->map)
            ->filterByWeapon($query, $filter->weapon)
            ->filterByRank($query, $filter->rank)
            ->filterByResult($query, $filter->result)
            ->filterByTerm($query, $filter->term, [
                'from' => $filter->term_from,
                'to' => $filter->term_to,
                'tz' => $filter->timezone,
                'filter' => $filter,
            ])
            ->filterByIdRange($query, $filter->id_from, $filter->id_to);
    }

    public function filterByLobby(Query $query, mixed $value): static
    {
        $value = trim(TypeHelper::stringOrNull($value) ?? '');
        if ($value === '') {
            return $this;
        }
        $query->andWhere(['{{lobby}}.[[key]]' => $value]);
        return $this;
    }

    public function filterByRule(Query $query, mixed $value): static
    {
        $value = trim(TypeHelper::stringOrNull($value) ?? '');
        if ($value === '') {
            return $this;
        }
        [$prefix, $key] = PrefixedKey::split($value, PrefixedKey::GAME_MODE);
        if ($prefix === PrefixedKey::GAME_MODE) {
            $query->andWhere(['{{game_mode}}.[[key]]' => $key]);
        } else {
            $query->andWhere(['{{rule}}.[[key]]' => $key]);
        }
        return $this;
    }

    public function filterByMap(Query $query, mixed $value): static
    {
        $value = trim(TypeHelper::stringOrNull($value) ?? '');
        if ($value === '') {
            return $this;
        }
        $query->andWhere(['{{map}}.[[key]]' => $value]);
        return $this;
    }

    public function filterByWeapon(Query $query, mixed $value): static
    {
        $value = trim(TypeHelper::stringOrNull($value) ?? '');
        if ($value === '') {
            return $this;
        }
        [$prefix, $key] = PrefixedKey::split($value, ...PrefixedKey::WEAPON_PREFIXES);
        switch ($prefix) {
            default:
                $query->andWhere(['{{weapon}}.[[key]]' => $key]);
                break;

            case PrefixedKey::WEAPON_TYPE:
                $query->andWhere(['{{weapon_type}}.[[key]]' => $key]);
                break;

            case PrefixedKey::SUB_WEAPON:
                $query->andWhere(['{{subweapon}}.[[key]]' => $key]);
                break;

            case PrefixedKey::SPECIAL_WEAPON:
                $query->andWhere(['{{special}}.[[key]]' => $key]);
                break;

            case PrefixedKey::MAIN_WEAPON:
                if (($main = Weapon::findOne(['key' => $key])) === null) {
                    $query->andWhere('1 = 0');
                } else {
                    $query->andWhere(['{{weapon}}.[[main_group_id]]' => $main->id]);
                }
                break;
        }
        return $this;
    }

    public function filterByRank(Query $query, mixed $value): static
    {
        [$prefix, $key] = PrefixedKey::split(TypeHelper::stringOrNull($value) ?? '', PrefixedKey::RANK_GROUP);
        if ($prefix === PrefixedKey::RANK_GROUP) {
            $query->andWhere(['{{rank_group}}.[[key]]' => $key]);
        } elseif ($key !== '') {
            $query->andWhere(['{{rank}}.[[key]]' => $key]);
        }
        return $this;
    }

    public function filterByResult(Query $query, mixed $result): static
    {
        if ($result === 'win' || $result === true) {
            $query->andWhere(['{{battle}}.[[is_win]]' => true]);
        } elseif ($result === 'lose' || $result === false) {
            $query->andWhere(['{{battle}}.[[is_win]]' => false]);
        }
        return $this;
    }

    /**
     * @param array{from?: mixed, to?: mixed, tz?: mixed, filter?: BattleFilterForm} $options
     */
    public function filterByTerm(Query $query, mixed $value, array $options = []): static
    {
        // Same conditions as BattleQuery::filterByTerm()
        foreach (BattleQuery::termConditions(TypeHelper::stringOrNull($value), $options) as $condition) {
            $query->andWhere($condition);
        }

        return $this;
    }

    public function filterByIdRange(Query $query, mixed $idFrom, mixed $idTo): static
    {
        // Same conditions as BattleQuery::filterByIdRange(); values that are not strings are ignored
        $idFrom = TypeHelper::stringOrNull($idFrom);
        if (($idFrom ?? '') !== '' && $idFrom > 0) {
            $query->andWhere(['>=', '{{battle}}.[[id]]', (int)$idFrom]);
        }
        $idTo = TypeHelper::stringOrNull($idTo);
        if (($idTo ?? '') !== '' && $idTo > 0) {
            $query->andWhere(['<=', '{{battle}}.[[id]]', (int)$idTo]);
        }
        return $this;
    }
}
