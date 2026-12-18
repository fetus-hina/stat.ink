<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use NoDiscard;
use TypeError;
use Yii;
use app\attributes\Behavior;
use app\attributes\InjectTo;
use app\components\behaviors\TimestampBehavior;
use app\components\helpers\Resource;
use app\components\helpers\TypeHelper;
use app\models\UserStat2;
use yii\db\ActiveRecord;
use yii\db\Query;
use yii\web\Application;

use function array_keys;
use function array_merge;
use function http_build_query;
use function implode;
use function is_array;
use function is_numeric;
use function microtime;
use function sprintf;
use function str_contains;
use function usleep;
use function vsprintf;

use const SORT_DESC;

/**
 * Implements what gii does not generate for UserStat2
 */
#[InjectTo([UserStat2::class])]
#[Behavior(
    TimestampBehavior::class,
    config: [
        'attributes' => [
            ActiveRecord::EVENT_BEFORE_INSERT => ['updated_at'],
            ActiveRecord::EVENT_BEFORE_UPDATE => ['updated_at'],
        ],
    ],
)]
trait UserStat2Trait
{
    /**
     * The names of the ranks for the JSON by the rank numbers, null for an unknown rank
     *
     * @var array<int, string|null>
     */
    private static array $rankNames = [];

    /**
     * Returns the name of the lock of getLock() for the user
     *
     * The name is that of the method of the model, as it was before getLock() moved into this trait, where
     * __METHOD__ gives the name of the trait. A process that runs another version of the code takes the same lock.
     */
    public static function getLockName(int $userId): string
    {
        return http_build_query([
            'method' => self::class . '::getLock',
            'id' => (string)$userId,
        ], '', '&');
    }

    /**
     * @return bool|Resource<string>
     */
    #[NoDiscard('the result tells whether the lock was taken, and a Resource releases it when dropped')]
    public static function getLock(int $userId, float $timeout = 10.0, bool $autoRelease = true): bool|Resource
    {
        $mutex = Yii::$app->pgMutex;
        $lockName = self::getLockName($userId);
        Yii::debug(sprintf(
            'Try to get UserStat2 lock for user #%d (%s)',
            $userId,
            Yii::$app instanceof Application ? 'webapp' : 'console',
        ));
        $time = microtime(true);
        do {
            if ($mutex->acquire($lockName)) {
                Yii::debug(sprintf(
                    'Got a UserStat2 lock for user #%d (%s)',
                    $userId,
                    Yii::$app instanceof Application ? 'webapp' : 'console',
                ));
                if ($autoRelease) {
                    return true;
                } else {
                    return new Resource($lockName, static function ($lockName): void {
                        $mutex = Yii::$app->pgMutex;
                        $mutex->release($lockName);
                    });
                }
            }
            usleep(50000);
        } while (microtime(true) - $time < $timeout);
        Yii::debug(sprintf(
            'Failed to get a lock for user #%d (%s)',
            $userId,
            Yii::$app instanceof Application ? 'webapp' : 'console',
        ));
        return false;
    }

    public function makeUpdate(): self
    {
        $excludeHaventWinLose = ['WHEN {{battle2}}.[[is_win]] IS NULL THEN 0'];
        $excludeHaventKillDeath = [
            'WHEN {{battle2}}.[[kill]] IS NULL THEN 0',
            'WHEN {{battle2}}.[[death]] IS NULL THEN 0',
        ];
        $excludeHaventTimes = [
            'WHEN {{battle2}}.[[start_at]] IS NULL THEN 0',
            'WHEN {{battle2}}.[[end_at]] IS NULL THEN 0',
        ];
        $excludeHaventInked = array_merge(
            $excludeHaventWinLose,
            ['WHEN {{battle2}}.[[my_point]] IS NULL THEN 0'],
        );
        $excludePrivate = [
            "WHEN {{lobby2}}.[[key]] = 'private' THEN 0",
            "WHEN {{mode2}}.[[key]] = 'private' THEN 0",
        ];
        $excludeNonTurfWar = [
            "WHEN {{rule2}}.[[key]] <> 'nawabari' THEN 0",
        ];
        $excludeNonGachi = [
            "WHEN {{rule2}}.[[key]] NOT IN ('area', 'yagura', 'hoko', 'asari') THEN 0",
        ];
        // EXTRACT returns NUMERIC (e.g. "340.000000") since PostgreSQL 14, which fails the
        // integer validation. The columns are TIMESTAMP(0), so the cast loses nothing.
        $timestamp = static fn (string $column): string => sprintf('EXTRACT(EPOCH FROM %s)::BIGINT', $column);
        $gachiRankPeak = static function (string $ruleKey) use ($excludePrivate): string {
            $db = self::getDb();
            return sprintf('MAX(CASE %s END)', implode(' ', array_merge(
                $excludePrivate,
                [
                    sprintf('WHEN {{rule2}}.[[key]] <> %s THEN 0', $db->quoteValue($ruleKey)),
                    'WHEN {{rank2a}}.[[int_base]] IS NULL AND {{rank2b}}.[[int_base]] IS NULL THEN 0',
                    sprintf(
                        'ELSE GREATEST(%s + %s, %s + %s)',
                        sprintf('(CASE %s END)', implode(' ', [
                            'WHEN {{rank2a}}.[[int_base]] IS NULL THEN 0',
                            'ELSE {{rank2a}}.[[int_base]]',
                        ])),
                        sprintf('(CASE %s END)', implode(' ', [
                            'WHEN {{rank2a}}.[[int_base]] IS NULL THEN 0',
                            'WHEN {{battle2}}.[[rank_exp]] IS NULL THEN 0',
                            'ELSE {{battle2}}.[[rank_exp]]',
                        ])),
                        sprintf('(CASE %s END)', implode(' ', [
                            'WHEN {{rank2b}}.[[int_base]] IS NULL THEN 0',
                            'ELSE {{rank2b}}.[[int_base]]',
                        ])),
                        sprintf('(CASE %s END)', implode(' ', [
                            'WHEN {{rank2b}}.[[int_base]] IS NULL THEN 0',
                            'WHEN {{battle2}}.[[rank_after_exp]] IS NULL THEN 0',
                            'ELSE {{battle2}}.[[rank_after_exp]]',
                        ])),
                    ),
                ],
            )));
        };
        $xPowerPeak = static function (string $ruleKey) use ($excludePrivate): string {
            $db = self::getDb();
            return sprintf('NULLIF(MAX(CASE %s END), 0.0)', implode(' ', array_merge(
                $excludePrivate,
                [
                    sprintf('WHEN {{rule2}}.[[key]] <> %s THEN NULL', $db->quoteValue($ruleKey)),
                    sprintf(
                        'WHEN {{rank2a}}.[[key]] <> %1$s AND {{rank2b}}.[[key]] <> %1$s THEN NULL',
                        $db->quoteValue('x'),
                    ),
                    vsprintf('ELSE GREATEST(%s, %s)', [
                        '{{battle2}}.[[x_power]]',
                        '{{battle2}}.[[x_power_after]]',
                    ]),
                ],
            )));
        };
        $query = new Query()
            ->select([
                // 総合
                'battles' => 'COUNT(*)',
                'have_win_lose' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludeHaventWinLose,
                    ['ELSE 1'],
                ))),
                'win_battles' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludeHaventWinLose,
                    [
                        'WHEN {{battle2}}.[[is_win]] = TRUE THEN 1',
                        'ELSE 0',
                    ],
                ))),
                'have_kill_death' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludeHaventKillDeath,
                    [
                        'ELSE 1',
                    ],
                ))),
                'kill' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludeHaventKillDeath,
                    [
                        'ELSE {{battle2}}.[[kill]]',
                    ],
                ))),
                'death' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludeHaventKillDeath,
                    [
                        'ELSE {{battle2}}.[[death]]',
                    ],
                ))),
                'have_kill_death_time' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludeHaventKillDeath,
                    $excludeHaventTimes,
                    [
                        'ELSE 1',
                    ],
                ))),
                'kill_with_time' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludeHaventKillDeath,
                    $excludeHaventTimes,
                    [
                        'ELSE {{battle2}}.[[kill]]',
                    ],
                ))),
                'death_with_time' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludeHaventKillDeath,
                    $excludeHaventTimes,
                    [
                        'ELSE {{battle2}}.[[death]]',
                    ],
                ))),
                'total_seconds' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludeHaventKillDeath,
                    $excludeHaventTimes,
                    [
                        sprintf(
                            'ELSE (%s - %s)',
                            $timestamp('{{battle2}}.[[end_at]]'),
                            $timestamp('{{battle2}}.[[start_at]]'),
                        ),
                    ],
                ))),
                // ナワバリ
                'turf_battles' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonTurfWar,
                    [
                        'ELSE 1',
                    ],
                ))),
                'turf_have_win_lose' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonTurfWar,
                    $excludeHaventWinLose,
                    [
                        'ELSE 1',
                    ],
                ))),
                'turf_win_battles' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonTurfWar,
                    $excludeHaventWinLose,
                    [
                        'WHEN {{battle2}}.[[is_win]] = TRUE THEN 1',
                        'ELSE 0',
                    ],
                ))),
                'turf_have_kill_death' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonTurfWar,
                    $excludeHaventKillDeath,
                    [
                        'ELSE 1',
                    ],
                ))),
                'turf_kill' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonTurfWar,
                    $excludeHaventKillDeath,
                    [
                        'ELSE {{battle2}}.[[kill]]',
                    ],
                ))),
                'turf_death' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonTurfWar,
                    $excludeHaventKillDeath,
                    [
                        'ELSE {{battle2}}.[[death]]',
                    ],
                ))),
                'turf_have_inked' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonTurfWar,
                    $excludeHaventInked,
                    [
                        'ELSE 1',
                    ],
                ))),
                'turf_total_inked' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonTurfWar,
                    $excludeHaventInked,
                    [
                        'WHEN {{battle2}}.[[is_win]] THEN {{battle2}}.[[my_point]] - 1000',
                        'ELSE {{battle2}}.[[my_point]]',
                    ],
                ))),
                'turf_max_inked' => sprintf('MAX(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonTurfWar,
                    $excludeHaventInked,
                    [
                        'WHEN {{battle2}}.[[is_win]] THEN {{battle2}}.[[my_point]] - 1000',
                        'ELSE {{battle2}}.[[my_point]]',
                    ],
                ))),
                // ガチ
                'gachi_battles' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonGachi,
                    [
                        'ELSE 1',
                    ],
                ))),
                'gachi_have_win_lose' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonGachi,
                    $excludeHaventWinLose,
                    [
                        'ELSE 1',
                    ],
                ))),
                'gachi_win_battles' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonGachi,
                    $excludeHaventWinLose,
                    [
                        'WHEN {{battle2}}.[[is_win]] = TRUE THEN 1',
                        'ELSE 0',
                    ],
                ))),
                'gachi_have_kill_death' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonGachi,
                    $excludeHaventKillDeath,
                    [
                        'ELSE 1',
                    ],
                ))),
                'gachi_kill' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonGachi,
                    $excludeHaventKillDeath,
                    [
                        'ELSE {{battle2}}.[[kill]]',
                    ],
                ))),
                'gachi_death' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonGachi,
                    $excludeHaventKillDeath,
                    [
                        'ELSE {{battle2}}.[[death]]',
                    ],
                ))),
                'gachi_kill_death_time' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonGachi,
                    $excludeHaventKillDeath,
                    $excludeHaventTimes,
                    [
                        'ELSE 1',
                    ],
                ))),
                'gachi_kill_with_time' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonGachi,
                    $excludeHaventKillDeath,
                    $excludeHaventTimes,
                    [
                        'ELSE {{battle2}}.[[kill]]',
                    ],
                ))),
                'gachi_death_with_time' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonGachi,
                    $excludeHaventKillDeath,
                    $excludeHaventTimes,
                    [
                        'ELSE {{battle2}}.[[death]]',
                    ],
                ))),
                'gachi_total_seconds' => sprintf('SUM(CASE %s END)', implode(' ', array_merge(
                    $excludePrivate,
                    $excludeNonGachi,
                    $excludeHaventKillDeath,
                    $excludeHaventTimes,
                    [
                        sprintf(
                            'ELSE (%s - %s)',
                            $timestamp('{{battle2}}.[[end_at]]'),
                            $timestamp('{{battle2}}.[[start_at]]'),
                        ),
                    ],
                ))),
                'area_rank_peak' => $gachiRankPeak('area'),
                'yagura_rank_peak' => $gachiRankPeak('yagura'),
                'hoko_rank_peak' => $gachiRankPeak('hoko'),
                'asari_rank_peak' => $gachiRankPeak('asari'),
                'area_x_power_peak' => $xPowerPeak('area'),
                'yagura_x_power_peak' => $xPowerPeak('yagura'),
                'hoko_x_power_peak' => $xPowerPeak('hoko'),
                'asari_x_power_peak' => $xPowerPeak('asari'),
            ])
            ->from('battle2')
            ->leftJoin('lobby2', '{{battle2}}.[[lobby_id]] = {{lobby2}}.[[id]]')
            ->leftJoin('mode2', '{{battle2}}.[[mode_id]] = {{mode2}}.[[id]]')
            ->leftJoin('rule2', '{{battle2}}.[[rule_id]] = {{rule2}}.[[id]]')
            ->leftJoin(['rank2a' => 'rank2'], '{{battle2}}.[[rank_id]] = {{rank2a}}.[[id]]')
            ->leftJoin(['rank2b' => 'rank2'], '{{battle2}}.[[rank_after_id]] = {{rank2b}}.[[id]]')
            ->where(['{{battle2}}.[[user_id]]' => $this->user_id]);

        // echo $query->createCommand()->rawSql . "\n";

        $row = $query->one();
        if (!is_array($row) || $row === []) {
            foreach (array_keys($this->attributes) as $k) {
                if ($k === 'user_id' || $k === 'updated_at') {
                    continue;
                }
                Yii::configure($this, [$k => 0]);
            }
        } else {
            // The aggregates are null without the battles, which are cast to 0 as they were
            foreach ($row as $k => $v) {
                if (str_contains($k, 'x_power')) {
                    Yii::configure($this, [$k => (float)TypeHelper::numericOrNull($v)]);
                } else {
                    Yii::configure($this, [$k => (int)TypeHelper::numericOrNull($v)]);
                }
            }
            $rules = ['area', 'yagura', 'hoko', 'asari'];
            foreach ($rules as $rule) {
                $last = $this->getLastBattle($rule);
                $this->{$rule . '_current_rank'} = $last['rank'] ?? null;
                $this->{$rule . '_current_x_power'} = $last['xpower'] ?? null;
            }
        }
        return $this;
    }

    /**
     * @return array{rank: int, xpower: numeric-string|null}|null
     */
    private function getLastBattle(string $ruleKey): ?array
    {
        $query = new Query()
            ->from('battle2')
            ->innerJoin('lobby2', '{{battle2}}.[[lobby_id]] = {{lobby2}}.[[id]]')
            ->innerJoin('mode2', '{{battle2}}.[[mode_id]] = {{mode2}}.[[id]]')
            ->innerJoin('rule2', '{{battle2}}.[[rule_id]] = {{rule2}}.[[id]]')
            ->leftJoin(['rank2a' => 'rank2'], '{{battle2}}.[[rank_id]] = {{rank2a}}.[[id]]')
            ->leftJoin(['rank2b' => 'rank2'], '{{battle2}}.[[rank_after_id]] = {{rank2b}}.[[id]]')
            ->andWhere(['and',
                ['{{battle2}}.[[user_id]]' => $this->user_id],
                // ['<>', '{{lobby2}}.[[key]]', 'private'],
                ['{{lobby2}}.[[key]]' => 'standard'],
                ['<>', '{{mode2}}.[[key]]', 'private'],
                ['{{rule2}}.[[key]]' => $ruleKey],
            ])
            ->orderBy(['{{battle2}}.[[id]]' => SORT_DESC])
            ->limit(1)
            ->select([
                'rank' => vsprintf('GREATEST(%s + %s, %s + %s)', [
                    sprintf('(CASE %s END)', implode(' ', [
                        'WHEN {{rank2a}}.[[int_base]] IS NULL THEN 0',
                        'ELSE {{rank2a}}.[[int_base]]',
                    ])),
                    sprintf('(CASE %s END)', implode(' ', [
                        'WHEN {{rank2a}}.[[int_base]] IS NULL THEN 0',
                        'WHEN {{battle2}}.[[rank_exp]] IS NULL THEN 0',
                        'ELSE {{battle2}}.[[rank_exp]]',
                    ])),
                    sprintf('(CASE %s END)', implode(' ', [
                        'WHEN {{rank2b}}.[[int_base]] IS NULL THEN 0',
                        'ELSE {{rank2b}}.[[int_base]]',
                    ])),
                    sprintf('(CASE %s END)', implode(' ', [
                        'WHEN {{rank2b}}.[[int_base]] IS NULL THEN 0',
                        'WHEN {{battle2}}.[[rank_after_exp]] IS NULL THEN 0',
                        'ELSE {{battle2}}.[[rank_after_exp]]',
                    ])),
                ]),
                'xpower' => sprintf('(CASE %s END)', implode(' ', [
                    'WHEN {{battle2}}.[[x_power_after]] IS NOT NULL THEN {{battle2}}.[[x_power_after]]',
                    'WHEN {{battle2}}.[[x_power]] IS NOT NULL THEN {{battle2}}.[[x_power]]',
                ])),
            ]);
        $row = $query->one();
        if (!is_array($row)) {
            return null;
        }

        $xpower = TypeHelper::stringOrNull($row['xpower']);
        return [
            'rank' => TypeHelper::int($row['rank']),
            'xpower' => match (true) {
                $xpower === null => null,
                is_numeric($xpower) => $xpower,
                default => throw new TypeError('The X Power is not a numeric value'),
            },
        ];
    }
}
