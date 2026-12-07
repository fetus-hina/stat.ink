<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show;

use LogicException;
use app\components\helpers\Battle as BattleHelper;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\PrefixedKey;
use app\components\helpers\TypeHelper;
use app\models\BattleFilterForm;
use app\models\SplatoonVersion;
use app\models\Weapon;
use yii\db\Query;

use function date;
use function gmdate;
use function mktime;
use function preg_match;
use function strtotime;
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
                'form' => $filter,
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
     * @param array{from?: mixed, to?: mixed, form?: BattleFilterForm} $options
     */
    public function filterByTerm(Query $query, mixed $value, array $options = []): static
    {
        $value = TypeHelper::stringOrNull($value) ?? '';
        $now = DateTimeHelper::requestTime();
        $currentPeriod = BattleHelper::calcPeriod($now);

        switch ($value) {
            case 'this-period':
                $query->andWhere(['{{battle}}.[[period]]' => $currentPeriod]);
                break;

            case 'last-period':
                $query->andWhere(['{{battle}}.[[period]]' => $currentPeriod - 1]);
                break;

            case '24h':
                $query->andWhere(['>=', '{{battle}}.[[at]]', gmdate('Y-m-d\TH:i:sP', $now - 86400)]);
                break;

            case 'today':
                $t = TypeHelper::int(mktime(0, 0, 0, (int)date('n', $now), (int)date('j', $now), (int)date('Y', $now)));
                $query->andWhere(['>=', '{{battle}}.[[at]]', gmdate('Y-m-d\TH:i:sP', $t)]);
                break;

            case 'yesterday':
                // 昨日の 00:00:00
                $t1 = TypeHelper::int(mktime(0, 0, 0, (int)date('n', $now), (int)date('j', $now) - 1, (int)date('Y', $now)));
                // 今日の 00:00:00
                $t2 = TypeHelper::int(mktime(0, 0, 0, (int)date('n', $now), (int)date('j', $now), (int)date('Y', $now)));
                $query->andWhere(['>=', '{{battle}}.[[at]]', gmdate('Y-m-d\TH:i:sP', $t1)]);
                $query->andWhere(['<', '{{battle}}.[[at]]', gmdate('Y-m-d\TH:i:sP', $t2)]);
                break;

            case 'term':
                $from = TypeHelper::stringOrNull($options['from'] ?? null) ?? '';
                if ($from !== '') {
                    if (($t = strtotime($from)) !== false) {
                        $query->andWhere(['>=', '{{battle}}.[[at]]', gmdate('Y-m-d\TH:i:sP', $t)]);
                    }
                }
                $to = TypeHelper::stringOrNull($options['to'] ?? null) ?? '';
                if ($to !== '') {
                    if (($t = strtotime($to)) !== false) {
                        $query->andWhere(['<=', '{{battle}}.[[at]]', gmdate('Y-m-d\TH:i:sP', $t)]);
                    }
                }
                break;

            default:
                if (preg_match('/^last-(\d+)-battles$/', $value, $match) === 1) {
                    $form = $options['form'] ?? throw new LogicException('The filter form is required');
                    $range = BattleHelper::getNBattlesRange($form, (int)$match[1]);
                    if (($range ?? []) === [] || $range['min_id'] < 1 || $range['max_id'] < 1) {
                        $query->andWhere('0 = 1');
                        break;
                    }
                    $query->andWhere(['between', '{{battle}}.[[id]]', $range['min_id'], $range['max_id']]);
                } elseif (preg_match('/^v\d+/', $value) === 1) {
                    [, $tag] = PrefixedKey::split($value, PrefixedKey::VERSION);
                    $version = SplatoonVersion::findOne(['tag' => $tag]);
                    if ($version === null) {
                        $query->andWhere('0 = 1');
                        break;
                    }
                    $query->andWhere(['{{battle}}.[[version_id]]' => $version->id]);
                }
                break;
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
