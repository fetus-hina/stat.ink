<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show;

use DateInterval;
use DateTimeInterface;
use LogicException;
use app\components\helpers\Battle as BattleHelper;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\PrefixedKey;
use app\components\helpers\TypeHelper;
use app\models\BattleFilterForm;
use app\models\SplatoonVersion;
use app\models\Timezone;
use app\models\Weapon;
use yii\db\Query;

use function preg_match;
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
     * @param array{from?: mixed, to?: mixed, tz?: mixed, form?: BattleFilterForm} $options
     */
    public function filterByTerm(Query $query, mixed $value, array $options = []): static
    {
        $value = TypeHelper::stringOrNull($value) ?? '';
        // 指定されたタイムゾーンで処理する
        $tz = Timezone::findDateTimeZone($options['tz'] ?? null);
        $now = DateTimeHelper::now()->setTimezone($tz);
        $currentPeriod = BattleHelper::calcPeriod($now->getTimestamp());
        $today = $now->setTime(0, 0, 0);

        switch ($value) {
            case 'this-period':
                $query->andWhere(['{{battle}}.[[period]]' => $currentPeriod]);
                break;

            case 'last-period':
                $query->andWhere(['{{battle}}.[[period]]' => $currentPeriod - 1]);
                break;

            case '24h':
                $query->andWhere([
                    '>=',
                    '{{battle}}.[[at]]',
                    $now->sub(new DateInterval('PT24H'))->format(DateTimeInterface::ATOM),
                ]);
                break;

            case 'today':
                $query->andWhere(['>=', '{{battle}}.[[at]]', $today->format(DateTimeInterface::ATOM)]);
                break;

            case 'yesterday':
                // 昨日の 00:00:00 から今日の 00:00:00 まで
                $query->andWhere([
                    '>=',
                    '{{battle}}.[[at]]',
                    $today->sub(new DateInterval('P1D'))->format(DateTimeInterface::ATOM),
                ]);
                $query->andWhere(['<', '{{battle}}.[[at]]', $today->format(DateTimeInterface::ATOM)]);
                break;

            case 'term':
                $from = TypeHelper::stringOrNull($options['from'] ?? null) ?? '';
                if ($from !== '') {
                    if (($t = DateTimeHelper::parse($from, $tz)) !== null) {
                        $query->andWhere(['>=', '{{battle}}.[[at]]', $t->format(DateTimeInterface::ATOM)]);
                    }
                }
                $to = TypeHelper::stringOrNull($options['to'] ?? null) ?? '';
                if ($to !== '') {
                    if (($t = DateTimeHelper::parse($to, $tz)) !== null) {
                        $query->andWhere(['<=', '{{battle}}.[[at]]', $t->format(DateTimeInterface::ATOM)]);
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
