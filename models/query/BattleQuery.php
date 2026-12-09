<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\query;

use DateTimeInterface;
use DateTimeZone;
use LogicException;
use app\components\helpers\Battle as BattleHelper;
use app\components\helpers\BattleSummarizer;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\PrefixedKey;
use app\components\helpers\TypeHelper;
use app\components\helpers\battleSummarizer\BattleSummary;
use app\models\Battle;
use app\models\BattleFilterForm;
use app\models\BattleImageType;
use app\models\SplatoonVersion;
use app\models\Timezone;
use app\models\Weapon;
use yii\db\ActiveQuery;

use function preg_match;
use function trim;

/**
 * @extends ActiveQuery<Battle>
 *
 * @property-read BattleSummary $summary
 */
final class BattleQuery extends ActiveQuery
{
    public function hasResultImage(): self
    {
        return $this->innerJoinWith(
            [
                'battleImages' => static function (ActiveQuery $query): void {
                    $query->onCondition(['{{battle_image}}.[[type_id]]' => BattleImageType::ID_RESULT]);
                },
            ],
            false,
        );
    }

    public function filter(BattleFilterForm $filter): self
    {
        return $this
            ->filterByScreenName($filter->screen_name)
            ->filterByLobby($filter->lobby)
            ->filterByRule($filter->rule)
            ->filterByMap($filter->map)
            ->filterByWeapon($filter->weapon)
            ->filterByRank($filter->rank)
            ->filterByResult($filter->result)
            ->filterByTerm($filter->term, [
                'filter' => $filter,
                'from' => $filter->term_from,
                'to' => $filter->term_to,
                'tz' => $filter->timezone,
            ])
            ->filterByIdRange($filter->id_from, $filter->id_to);
    }

    public function filterByScreenName(?string $value): self
    {
        $value = trim((string)$value);
        if ($value === '') {
            return $this;
        }
        return $this->innerJoinWith('user')->andWhere(['{{user}}.[[screen_name]]' => $value]);
    }

    public function filterByLobby(?string $value): self
    {
        $value = trim((string)$value);
        if ($value === '') {
            return $this;
        }
        $this->innerJoinWith('lobby');
        $this->andWhere(['{{lobby}}.[[key]]' => $value]);
        return $this;
    }

    public function filterByRule(?string $value): self
    {
        $value = trim((string)$value);
        if ($value === '') {
            return $this;
        }
        $this->innerJoinWith('rule');
        [$prefix, $key] = PrefixedKey::split($value, PrefixedKey::GAME_MODE);
        if ($prefix === PrefixedKey::GAME_MODE) {
            $this->innerJoinWith('rule.mode');
            $this->andWhere(['{{game_mode}}.[[key]]' => $key]);
        } else {
            $this->andWhere(['{{rule}}.[[key]]' => $key]);
        }
        return $this;
    }

    public function filterByMap(?string $value): self
    {
        $value = trim((string)$value);
        if ($value === '') {
            return $this;
        }
        return $this->innerJoinWith('map')->andWhere(['{{map}}.[[key]]' => $value]);
    }

    public function filterByWeapon(?string $value): self
    {
        $value = trim((string)$value);
        if ($value === '') {
            return $this;
        }
        $this->innerJoinWith('weapon');
        [$prefix, $key] = PrefixedKey::split($value, ...PrefixedKey::WEAPON_PREFIXES);
        switch ($prefix) {
            default:
                $this->andWhere(['{{weapon}}.[[key]]' => $key]);
                break;

            case PrefixedKey::WEAPON_TYPE:
                $this->innerJoinWith('weapon.type');
                $this->andWhere(['{{weapon_type}}.[[key]]' => $key]);
                break;

            case PrefixedKey::SUB_WEAPON:
                $this->innerJoinWith('weapon.subweapon');
                $this->andWhere(['{{subweapon}}.[[key]]' => $key]);
                break;

            case PrefixedKey::SPECIAL_WEAPON:
                $this->innerJoinWith('weapon.special');
                $this->andWhere(['{{special}}.[[key]]' => $key]);
                break;

            case PrefixedKey::MAIN_WEAPON:
                if (($main = Weapon::findOne(['key' => $key])) === null) {
                    $this->andWhere('1 = 0');
                } else {
                    $this->andWhere(['{{weapon}}.[[main_group_id]]' => $main->id]);
                }
                break;
        }
        return $this;
    }

    public function filterByRank(?string $rank): self
    {
        [$prefix, $key] = PrefixedKey::split($rank ?? '', PrefixedKey::RANK_GROUP);
        if ($prefix === PrefixedKey::RANK_GROUP) {
            $this->innerJoinWith(['rank', 'rank.group']);
            $this->andWhere(['{{rank_group}}.[[key]]' => $key]);
        } elseif ($key !== '') {
            $this->innerJoinWith('rank');
            $this->andWhere(['{{rank}}.[[key]]' => $key]);
        }
        return $this;
    }

    public function filterByResult(string|bool|null $result): self
    {
        if ($result === 'win' || $result === true) {
            $this->andWhere(['{{battle}}.[[is_win]]' => true]);
        } elseif ($result === 'lose' || $result === false) {
            $this->andWhere(['{{battle}}.[[is_win]]' => false]);
        }
        return $this;
    }

    /**
     * @param array{filter?: BattleFilterForm, from?: mixed, to?: mixed, tz?: mixed} $options
     */
    public function filterByTerm(?string $value, array $options = []): self
    {
        foreach (self::termConditions($value, $options) as $condition) {
            $this->andWhere($condition);
        }

        return $this;
    }

    /**
     * The conditions on {{battle}} for a term filter of Splatoon 1
     *
     * Also used by the user stats, which filter a plain Query.
     *
     * @param array{filter?: BattleFilterForm, from?: mixed, to?: mixed, tz?: mixed} $options
     * @return list<string|array<mixed>>
     */
    public static function termConditions(?string $value, array $options = []): array
    {
        // 指定されたタイムゾーンで処理する
        $tz = Timezone::findDateTimeZone($options['tz'] ?? null);
        $now = DateTimeHelper::now()->setTimezone($tz);
        $currentPeriod = BattleHelper::calcPeriod($now->getTimestamp());
        $format = static fn (DateTimeInterface $time): string => $time->format(DateTimeInterface::ATOM);

        return match ($value) {
            'this-period' => [['{{battle}}.[[period]]' => $currentPeriod]],
            'last-period' => [['{{battle}}.[[period]]' => $currentPeriod - 1]],
            // "24 hours" and "today" go up to the latest battle, with no end
            '24h' => [['>=', '{{battle}}.[[at]]', $format(DateTimeHelper::termRange('24h', $now)[0])]],
            'today' => [['>=', '{{battle}}.[[at]]', $format(DateTimeHelper::termRange('today', $now)[0])]],
            'yesterday' => self::rangeConditions(...DateTimeHelper::termRange('yesterday', $now)),
            'term' => self::customTermConditions($options['from'] ?? null, $options['to'] ?? null, $tz),
            default => self::otherTermConditions($value, $options['filter'] ?? null),
        };
    }

    /**
     * @return list<array<mixed>>
     */
    private static function rangeConditions(DateTimeInterface $from, DateTimeInterface $to): array
    {
        return [
            ['>=', '{{battle}}.[[at]]', $from->format(DateTimeInterface::ATOM)],
            ['<', '{{battle}}.[[at]]', $to->format(DateTimeInterface::ATOM)],
        ];
    }

    /**
     * @return list<array<mixed>>
     */
    private static function customTermConditions(mixed $from, mixed $to, DateTimeZone $tz): array
    {
        $conditions = [];
        $from = DateTimeHelper::parse(TypeHelper::stringOrNull($from), $tz);
        if ($from !== null) {
            $conditions[] = ['>=', '{{battle}}.[[at]]', $from->format(DateTimeInterface::ATOM)];
        }
        $to = DateTimeHelper::parse(TypeHelper::stringOrNull($to), $tz);
        if ($to !== null) {
            $conditions[] = ['<=', '{{battle}}.[[at]]', $to->format(DateTimeInterface::ATOM)];
        }
        return $conditions;
    }

    /**
     * "last-N-battles" and a version
     *
     * @return list<string|array<mixed>>
     */
    private static function otherTermConditions(?string $value, ?BattleFilterForm $filter): array
    {
        if (preg_match('/^last-(\d+)-battles$/', $value ?? '', $match) === 1) {
            $range = BattleHelper::getNBattlesRange(
                $filter ?? throw new LogicException('The filter form is required'),
                (int)$match[1],
            );
            if (($range ?? []) === [] || $range['min_id'] < 1 || $range['max_id'] < 1) {
                return ['1 <> 1']; // Always false
            }
            return [['between', '{{battle}}.[[id]]', $range['min_id'], $range['max_id']]];
        }

        if (preg_match('/^v\d+/', $value ?? '') === 1) {
            [, $tag] = PrefixedKey::split($value, PrefixedKey::VERSION);
            $version = SplatoonVersion::findOne(['tag' => $tag]);
            return $version === null
                ? ['1 <> 1'] // Always false
                : [['{{battle}}.[[version_id]]' => $version->id]];
        }

        return [];
    }

    public function filterByIdRange(int|string|null $idFrom, int|string|null $idTo): self
    {
        if (!TypeHelper::isBlank($idFrom) && $idFrom > 0) {
            $this->andWhere(['>=', '{{battle}}.[[id]]', (int)$idFrom]);
        }
        if (!TypeHelper::isBlank($idTo) && $idTo > 0) {
            $this->andWhere(['<=', '{{battle}}.[[id]]', (int)$idTo]);
        }
        return $this;
    }

    public function getSummary(): BattleSummary
    {
        return BattleSummarizer::getSummary($this);
    }
}
