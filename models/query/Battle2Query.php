<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\query;

use DateInterval;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use Throwable;
use Yii;
use app\components\helpers\Battle as BattleHelper;
use app\components\helpers\BattleSummarizer;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\PrefixedKey;
use app\components\helpers\TypeHelper;
use app\components\helpers\battleSummarizer\BattleSummary;
use app\models\Battle2;
use app\models\Battle2FilterForm;
use app\models\Map2;
use app\models\Special2;
use app\models\SplatoonVersion2;
use app\models\Subweapon2;
use app\models\Timezone;
use app\models\User;
use app\models\Weapon2;
use app\models\WeaponType2;
use yii\db\ActiveQuery;
use yii\helpers\ArrayHelper;

use function array_map;
use function count;
use function explode;
use function implode;
use function in_array;
use function is_bool;
use function preg_match;
use function sprintf;

/**
 * @extends ActiveQuery<Battle2>
 * @property-read BattleSummary $summary
 */
final class Battle2Query extends ActiveQuery
{
    public function withFreshness(): self
    {
        $alias = TypeHelper::string($this->getTableNameAndAlias()[1]);
        if (($this->select ?? []) === []) {
            $this->select = ["{$alias}.*"];
        }
        $this->select['freshness_id'] = 'freshness2.id';
        $this->join[] = [
            'LEFT JOIN',
            'freshness2',
            "{$alias}.freshness <@ freshness2.range",
        ];
        return $this;
    }

    public function applyFilter(Battle2FilterForm $form): self
    {
        $and = ['and'];
        if (!TypeHelper::isBlank($form->screen_name)) {
            $this->innerJoinWith('user');
            $and[] = ['{{user}}.[[screen_name]]' => $form->screen_name];
        }
        if (!TypeHelper::isBlank($form->rule)) {
            $parts = explode('-', $form->rule);
            if (count($parts) === 3) {
                $this->innerJoinWith(['lobby', 'mode', 'rule']);
                switch ($parts[0]) {
                    case 'any':
                        break;

                    case 'any_squad':
                        $and[] = ['lobby2.key' => ['squad_2', 'squad_4']];
                        break;

                    default:
                        $and[] = ['lobby2.key' => $parts[0]];
                        break;
                }
                $and[] = ['mode2.key' => $parts[1]];
                switch ($parts[2]) {
                    case 'any':
                        break;

                    case 'gachi':
                        $and[] = ['rule2.key' => ['area', 'yagura', 'hoko', 'asari']];
                        break;

                    default:
                        $and[] = ['rule2.key' => $parts[2]];
                        break;
                }
            }
        }
        if (!TypeHelper::isBlank($form->map)) {
            if ($form->map !== 'mystery') {
                $this->innerJoinWith(['map']);
                $and[] = ['{{map2}}.[[key]]' => (string)$form->map];
            } else {
                $and[] = [
                    '{{battle2}}.[[map_id]]' => ArrayHelper::getColumn(
                        Map2::find()
                            ->andWhere(['like', 'key', 'mystery%', false])
                            ->asArray()
                            ->all(),
                        'id',
                    ),
                ];
            }
        }
        if (!TypeHelper::isBlank($form->weapon)) {
            [$prefix, $key] = PrefixedKey::split($form->weapon, ...PrefixedKey::WEAPON_PREFIXES);
            switch ($prefix) {
                default:
                    $weapon = Weapon2::findOne(['key' => $key]);
                    $and[] = ['battle2.weapon_id' => $weapon?->id];
                    break;

                case PrefixedKey::WEAPON_TYPE:
                    $this->innerJoinWith('weapon');
                    $type = WeaponType2::findOne(['key' => $key]);
                    $and[] = ['weapon2.type_id' => $type?->id];
                    break;

                case PrefixedKey::MAIN_WEAPON:
                    $this->innerJoinWith('weapon');
                    $main = Weapon2::findOne(['key' => $key]);
                    $and[] = ['weapon2.main_group_id' => $main?->id];
                    break;

                case PrefixedKey::SUB_WEAPON:
                    $this->innerJoinWith('weapon');
                    $sub = Subweapon2::findOne(['key' => $key]);
                    $and[] = ['weapon2.subweapon_id' => $sub?->id];
                    break;

                case PrefixedKey::SPECIAL_WEAPON:
                    $this->innerJoinWith('weapon');
                    $sp = Special2::findOne(['key' => $key]);
                    $and[] = ['weapon2.special_id' => $sp?->id];
                    break;
            }
        }
        if (!TypeHelper::isBlank($form->rank)) {
            $this->innerJoinWith(['rank', 'rank.group']);
            [$prefix, $key] = PrefixedKey::split($form->rank, PrefixedKey::RANK_GROUP);
            if ($prefix === PrefixedKey::RANK_GROUP) {
                $and[] = ['rank_group2.key' => $key];
            } else {
                $and[] = ['rank2.key' => $key];
            }
        }
        if (!TypeHelper::isBlank($form->result) || is_bool($form->result)) {
            $and[] = [
                'battle2.is_win' => ($form->result === 'win' || $form->result === true),
            ];
        }
        if (!TypeHelper::isBlank($form->has_disconnect) || is_bool($form->has_disconnect)) {
            $value = $form->has_disconnect === 'yes' || $form->has_disconnect === true;
            $and[] = ['battle2.has_disconnect' => $value];
        }
        if (!TypeHelper::isBlank($form->id_from) && $form->id_from > 0) {
            $and[] = ['>=', 'battle2.id', (int)$form->id_from];
        }
        if (!TypeHelper::isBlank($form->id_to) && $form->id_to > 0) {
            $and[] = ['<=', 'battle2.id', (int)$form->id_to];
        }
        if (!TypeHelper::isBlank($form->getFilterTeam())) {
            $and[] = ['battle2.my_team_id' => $form->getFilterTeam()];
        }
        if (($form->getFilterIdRange() ?? []) !== []) {
            $and[] = ['between',
                'battle2.id',
                (int)$form->getFilterIdRange()[0],
                (int)$form->getFilterIdRange()[1],
            ];
        }
        if (($form->getFilterPeriod() ?? []) !== []) {
            $and[] = ['between',
                'battle2.period',
                (int)$form->getFilterPeriod()[0],
                (int)$form->getFilterPeriod()[1],
            ];
        }
        if (!TypeHelper::isBlank($form->getFilterWithPrincipalId())) {
            $this->innerJoinWith('battlePlayersPure');
            $and[] = ['{{battle_player2}}.[[splatnet_id]]' => $form->getFilterWithPrincipalId()];

            if (in_array((string)$form->with_team, ['good', 'bad'], true)) {
                $and[] = [
                    '{{battle_player2}}.[[is_my_team]]' => $form->with_team === 'good',
                ];
            }
        }
        if (count($and) > 1) {
            $this->andWhere($and);
        }
        if (!TypeHelper::isBlank($form->term)) {
            $this->filterTerm($form->term, [
                'from' => $form->term_from,
                'to' => $form->term_to,
                'filter' => $form,
                'timeZone' => $form->timezone,
            ]);
        }

        return $this;
    }

    /**
     * @param array{from?: mixed, to?: mixed, filter?: Battle2FilterForm, timeZone?: mixed} $options
     */
    public function filterTerm(string $term, array $options): self
    {
        // DateTimeZone
        $tz = (static function (?string $tzIdent): DateTimeZone {
            if (!TypeHelper::isBlank($tzIdent) && (($model = Timezone::findOne(['identifier' => $tzIdent])) !== null)) {
                return new DateTimeZone($model->identifier);
            }
            return new DateTimeZone(Yii::$app->timeZone);
        })(TypeHelper::stringOrNull($options['timeZone'] ?? null));

        // DateTimeImmutable
        $now = new DateTimeImmutable()
            ->setTimestamp(DateTimeHelper::requestTime())
            ->setTimezone($tz);
        $currentPeriod = BattleHelper::calcPeriod2($now->getTimestamp());
        $date = sprintf('(CASE %s END)::timestamp with time zone', implode(' ', [
            'WHEN {{battle2}}.[[start_at]] IS NOT NULL THEN {{battle2}}.[[start_at]]',
            "WHEN {{battle2}}.[[end_at]] IS NOT NULL THEN {{battle2}}.[[end_at]] - '3 minutes'::interval",
            'WHEN {{battle2}}.[[period]] IS NOT NULL THEN PERIOD2_TO_TIMESTAMP({{battle2}}.[[period]])',
            "ELSE {{battle2}}.[[created_at]] - '4 minutes'::interval",
        ]));

        switch ($term) {
            case 'this-period':
                $this->andWhere(['battle2.period' => $currentPeriod]);
                break;

            case 'last-period':
                $this->andWhere(['battle2.period' => $currentPeriod - 1]);
                break;

            case '24h':
                $t = $now->sub(new DateInterval('PT24H'));
                $this->andWhere(
                    ['>', $date, $t->format(DateTime::ATOM)],
                );
                break;

            case 'today':
                $today = $now->setTime(0, 0, 0);
                $tomorrow = $today->add(new DateInterval('P1D'));
                $this->andWhere(['and',
                    ['>=', $date, $today->format(DateTime::ATOM)],
                    ['<', $date, $tomorrow->format(DateTime::ATOM)],
                ]);
                break;

            case 'yesterday':
                $today = $now->setTime(0, 0, 0);
                $yesterday = $today->sub(new DateInterval('P1D'));
                $this->andWhere(['and',
                    ['>=', $date, $yesterday->format(DateTime::ATOM)],
                    ['<', $date, $today->format(DateTime::ATOM)],
                ]);
                break;

            case 'this-month-utc':
                $utcNow = new DateTimeImmutable()
                    ->setTimezone(new DateTimeZone('Etc/UTC'))
                    ->setTimestamp($now->getTimestamp());
                $thisMonth = new DateTimeImmutable()
                    ->setTimezone(new DateTimeZone('Etc/UTC'))
                    ->setDate((int)$utcNow->format('Y'), (int)$utcNow->format('n'), 1)
                    ->setTime(0, 0, 0);
                $this->andWhere([
                    'between',
                    'battle2.period',
                    BattleHelper::calcPeriod2($thisMonth->getTimestamp()),
                    BattleHelper::calcPeriod2($now->getTimestamp()),
                ]);
                break;

            case 'last-month-utc':
                $utcNow = new DateTimeImmutable()
                    ->setTimezone(new DateTimeZone('Etc/UTC'))
                    ->setTimestamp($now->getTimestamp());

                $lastMonthPeriod = BattleHelper::calcPeriod2(
                    new DateTimeImmutable()
                        ->setTimezone(new DateTimeZone('Etc/UTC'))
                        ->setDate((int)$utcNow->format('Y'), (int)$utcNow->format('n') - 1, 1)
                        ->setTime(0, 0, 0)
                        ->getTimestamp(),
                );

                $thisMonthPeriod = BattleHelper::calcPeriod2(
                    new DateTimeImmutable()
                        ->setTimezone(new DateTimeZone('Etc/UTC'))
                        ->setDate((int)$utcNow->format('Y'), (int)$utcNow->format('n'), 1)
                        ->setTime(0, 0, 0)
                        ->getTimestamp(),
                );

                $this->andWhere(['and',
                    ['>=', 'battle2.period', $lastMonthPeriod],
                    ['<', 'battle2.period', $thisMonthPeriod],
                ]);
                break;

            case 'this-fest':
                try {
                    if (($form = $options['filter'] ?? null) === null) {
                        throw new Exception();
                    }

                    if (($user = User::findOne(['screen_name' => $form->screen_name])) === null) {
                        throw new Exception();
                    }

                    if ((($range = BattleHelper::getLastPlayedSplatfestPeriodRange2($user)) ?? []) === []) {
                        throw new Exception();
                    }

                    $this->andWhere(['between', 'battle2.period', $range[0], $range[1]]);
                } catch (Throwable $e) {
                    $this->andWhere('0 = 1');
                }
                break;

            case 'term':
                try {
                    $fromStr = TypeHelper::stringOrNull($options['from'] ?? null) ?? '';
                    $toStr = TypeHelper::stringOrNull($options['to'] ?? null) ?? '';
                    $from = $fromStr !== ''
                        ? new DateTimeImmutable($fromStr)->setTimezone($tz)
                        : null;
                    $to = $toStr !== ''
                        ? new DateTimeImmutable($toStr)->setTimezone($tz)
                        : null;
                    if ($from !== null) {
                        $this->andWhere(
                            ['>=', $date, $from->format(DateTime::ATOM)],
                        );
                    }
                    if ($to !== null) {
                        $this->andWhere(
                            ['<', $date, $to->format(DateTime::ATOM)],
                        );
                    }
                } catch (Throwable $e) {
                }
                break;

            default:
                if (
                    isset($options['filter']) &&
                    preg_match('/^last-(\d+)-battles$/', $term, $match) === 1
                ) {
                    $range = BattleHelper::getNBattlesRange2(
                        $options['filter'],
                        (int)$match[1],
                    );
                    if (($range ?? []) !== [] && $range['min_id'] !== 0 && $range['max_id'] !== 0) {
                        $this->andWhere([
                            'between',
                            'battle2.id',
                            $range['min_id'],
                            $range['max_id'],
                        ]);
                    }
                } elseif (preg_match('/^last-(\d+)-periods$/', $term, $match) === 1) {
                    $currentPeriod = BattleHelper::calcPeriod2($now->getTimestamp());
                    $this->andWhere([
                        'between',
                        'battle2.period',
                        $currentPeriod - $match[1] + 1,
                        $currentPeriod,
                    ]);
                } elseif (preg_match('/^~?v\d+/', $term) === 1) {
                    $versions = (static function () use ($term): array {
                        $query = SplatoonVersion2::find();
                        [$prefix, $tag] = PrefixedKey::split(
                            $term,
                            PrefixedKey::VERSION,
                            PrefixedKey::VERSION_GROUP,
                        );
                        if ($prefix === PrefixedKey::VERSION_GROUP) {
                            $query->innerJoinWith('group', false)
                                ->andWhere([
                                    'splatoon_version_group2.tag' => $tag,
                                ]);
                        } else {
                            $query->andWhere(['tag' => $tag]);
                        }
                        return array_map(
                            static fn (SplatoonVersion2 $version): int => $version->id,
                            $query->all(),
                        );
                    })();
                    if ($versions === []) {
                        $this->andWhere('1 <> 1'); // Always false
                    } else {
                        $this->andWhere(['battle2.version_id' => $versions]);
                    }
                }
                break;
        }
        return $this;
    }

    public function getSummary(): BattleSummary
    {
        return BattleSummarizer::getSummary2($this);
    }
}
