<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\query;

use DateInterval;
use DateTimeInterface;
use DateTimeZone;
use Yii;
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

use function is_scalar;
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
        // 指定されたタイムゾーンで処理する
        $tzIdent = $options['tz'] ?? Yii::$app->timeZone;
        if (!is_scalar($tzIdent) || ($tzModel = Timezone::findOne(['identifier' => $tzIdent])) === null) {
            $tzModel = Timezone::findOne(['identifier' => Yii::$app->timeZone]);
        }
        $tz = new DateTimeZone($tzModel->identifier ?? Yii::$app->timeZone);
        $now = DateTimeHelper::now()->setTimezone($tz);
        $today = $now->setTime(0, 0, 0);
        $currentPeriod = BattleHelper::calcPeriod($now->getTimestamp());
        $format = static fn (DateTimeInterface $time): string => $time->format(DateTimeInterface::ATOM);

        switch ($value) {
            case 'this-period':
                $this->andWhere(['{{battle}}.[[period]]' => $currentPeriod]);
                break;

            case 'last-period':
                $this->andWhere(['{{battle}}.[[period]]' => $currentPeriod - 1]);
                break;

            case '24h':
                $this->andWhere(['>=', '{{battle}}.[[at]]', $format($now->sub(new DateInterval('PT24H')))]);
                break;

            case 'today':
                $this->andWhere(['>=', '{{battle}}.[[at]]', $format($today)]);
                break;

            case 'yesterday':
                $this->andWhere(['>=', '{{battle}}.[[at]]', $format($today->sub(new DateInterval('P1D')))]);
                $this->andWhere(['<', '{{battle}}.[[at]]', $format($today)]);
                break;

            case 'term':
                $from = DateTimeHelper::parse(TypeHelper::stringOrNull($options['from'] ?? null), $tz);
                if ($from !== null) {
                    $this->andWhere(['>=', '{{battle}}.[[at]]', $format($from)]);
                }
                $to = DateTimeHelper::parse(TypeHelper::stringOrNull($options['to'] ?? null), $tz);
                if ($to !== null) {
                    $this->andWhere(['<=', '{{battle}}.[[at]]', $format($to)]);
                }
                break;

            default:
                if (isset($options['filter']) && preg_match('/^last-(\d+)-battles$/', $value ?? '', $match) === 1) {
                    $range = BattleHelper::getNBattlesRange($options['filter'], (int)$match[1]);
                    if (($range ?? []) === [] || $range['min_id'] < 1 || $range['max_id'] < 1) {
                        $this->andWhere('1 <> 1'); // Always false
                    } else {
                        $this->andWhere(['between', '{{battle}}.[[id]]', $range['min_id'], $range['max_id']]);
                    }
                } elseif (preg_match('/^v\d+/', $value ?? '') === 1) {
                    [, $tag] = PrefixedKey::split($value, PrefixedKey::VERSION);
                    $version = SplatoonVersion::findOne(['tag' => $tag]);
                    if ($version === null) {
                        $this->andWhere('1 <> 1'); // Always false
                    } else {
                        $this->andWhere(['{{battle}}.[[version_id]]' => $version->id]);
                    }
                }
                break;
        }

        return $this;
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
