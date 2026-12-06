<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\salmon\v3\stats\schedule;

use app\components\helpers\TypeHelper;
use app\models\SalmonSchedule3;
use app\models\User;
use yii\db\Connection;
use yii\db\Expression;
use yii\db\Query;
use yii\db\Transaction;

use function implode;
use function vsprintf;

use const SORT_ASC;

trait OverfishingTrait
{
    /**
     * @phpstan-return OverfishingStats|null
     */
    private function getOverfishingStats(
        Connection $db,
        User $user,
        SalmonSchedule3 $schedule,
    ): ?array {
        return $db->transaction(
            function (Connection $db) use ($user, $schedule): ?array {
                if ($this->createOverfishingEventWaveCountTmpTable($db, $user, $schedule) < 1) {
                    return null;
                }

                return [
                    'total' => $this->getOverfishingTotalStats($db, $user, $schedule),
                    'waves' => $this->getOverfishingWavesStats($db, $user, $schedule),
                ];
            },
            Transaction::REPEATABLE_READ,
        );
    }

    /**
     * Creates temporary table "{{%tmp_salmon3_event_wave_count}}" for overfishing stats
     *
     * @internal
     * @return int Number of jobs
     */
    private function createOverfishingEventWaveCountTmpTable(
        Connection $db,
        User $user,
        SalmonSchedule3 $schedule,
    ): int {
        $select = new Query()
            ->select([
                'salmon_id' => '{{%salmon3}}.[[id]]',
                'event_waves' => vsprintf('SUM(CASE %s END)', [
                    implode(' ', [
                        'WHEN {{%salmon_wave3}}.[[event_id]] IS NULL THEN 0',
                        'ELSE 1',
                    ]),
                ]),
            ])
            ->from('{{%salmon3}}')
            ->innerJoin(
                '{{%salmon_wave3}}',
                '{{%salmon3}}.[[id]] = {{%salmon_wave3}}.[[salmon_id]]',
            )
            ->andWhere([
                '{{%salmon3}}.[[is_deleted]]' => false,
                '{{%salmon3}}.[[is_eggstra_work]]' => false,
                '{{%salmon3}}.[[is_private]]' => false,
                '{{%salmon3}}.[[schedule_id]]' => (int)$schedule->id,
                '{{%salmon3}}.[[user_id]]' => (int)$user->id,
            ])
            ->groupBy(['{{%salmon3}}.[[id]]'])
            ->orderBy(['{{%salmon3}}.[[id]]' => SORT_ASC]);

        $sql = vsprintf('CREATE TEMPORARY TABLE %s ( %s ) ON COMMIT DROP', [
            $db->quoteTableName('{{%tmp_salmon3_event_wave_count}}'),
            implode(', ', [
                '[[salmon_id]] BIGINT NOT NULL PRIMARY KEY',
                '[[event_waves]] INTEGER NOT NULL CHECK ([[event_waves]] BETWEEN 0 AND 3)',
            ]),
        ]);
        $db->createCommand($sql)->execute();

        $sql = vsprintf('INSERT INTO %s %s', [
            $db->quoteTableName('{{%tmp_salmon3_event_wave_count}}'),
            $select->createCommand($db)->rawSql,
        ]);
        $db->createCommand($sql)->execute();

        return TypeHelper::int(
            $db
                ->createCommand('SELECT COUNT(*) FROM {{%tmp_salmon3_event_wave_count}}')
                ->queryScalar(),
        );
    }

    /**
     * @phpstan-return TotalEggs
     */
    private function getOverfishingTotalStats(
        Connection $db,
        User $user,
        SalmonSchedule3 $schedule,
    ): array {
        $totalNight = static fn (int $n): string => vsprintf(
            'MAX(CASE WHEN %s.%s <= %d THEN %s.%s ELSE 0 END)',
            [
                $db->quoteTableName('{{%tmp_salmon3_event_wave_count}}'),
                $db->quoteColumnName('event_waves'),
                $n,
                $db->quoteTableName('{{%salmon3}}'),
                $db->quoteColumnName('golden_eggs'),
            ],
        );

        $select = new Query()
            ->select([
                'total_3_night' => $totalNight(3),
                'total_2_night' => $totalNight(2),
                'total_1_night' => $totalNight(1),
                'total_0_night' => $totalNight(0),
            ])
            ->from('{{%salmon3}}')
            ->innerJoin(
                '{{%tmp_salmon3_event_wave_count}}',
                '{{%salmon3}}.[[id]] = {{%tmp_salmon3_event_wave_count}}.[[salmon_id]]',
            )
            ->andWhere([
                '{{%salmon3}}.[[is_deleted]]' => false,
                '{{%salmon3}}.[[is_eggstra_work]]' => false,
                '{{%salmon3}}.[[is_private]]' => false,
                '{{%salmon3}}.[[schedule_id]]' => (int)$schedule->id,
                '{{%salmon3}}.[[user_id]]' => (int)$user->id,
            ]);
        $row = TypeHelper::array($select->createCommand($db)->queryOne());
        return [
            'total_3_night' => TypeHelper::intOrNull($row['total_3_night']),
            'total_2_night' => TypeHelper::intOrNull($row['total_2_night']),
            'total_1_night' => TypeHelper::intOrNull($row['total_1_night']),
            'total_0_night' => TypeHelper::intOrNull($row['total_0_night']),
        ];
    }

    /**
     * @phpstan-return WaveStats[]
     */
    private function getOverfishingWavesStats(
        Connection $db,
        User $user,
        SalmonSchedule3 $schedule,
    ): array {
        $eventId = new Expression('COALESCE({{%salmon_wave3}}.[[event_id]], -1)');
        $select = new Query()
            ->select([
                'event_id' => $eventId,
                'tide_id' => '{{%salmon_wave3}}.[[tide_id]]',
                'golden_eggs' => 'MAX({{%salmon_wave3}}.[[golden_delivered]])',
            ])
            ->from('{{%salmon3}}')
            ->innerJoin(
                '{{%salmon_wave3}}',
                vsprintf('((%s))', [
                    implode(') AND (', [
                        '{{%salmon3}}.[[id]] = {{%salmon_wave3}}.[[salmon_id]]',
                        '{{%salmon_wave3}}.[[wave]] BETWEEN 1 AND 3',
                    ]),
                ]),
            )
            ->andWhere([
                '{{%salmon3}}.[[is_deleted]]' => false,
                '{{%salmon3}}.[[is_eggstra_work]]' => false,
                '{{%salmon3}}.[[is_private]]' => false,
                '{{%salmon3}}.[[schedule_id]]' => (int)$schedule->id,
                '{{%salmon3}}.[[user_id]]' => (int)$user->id,
            ])
            ->andWhere('{{%salmon_wave3}}.[[golden_delivered]] IS NOT NULL')
            ->andWhere('{{%salmon_wave3}}.[[tide_id]] IS NOT NULL')
            ->groupBy([
                $eventId,
                '{{%salmon_wave3}}.[[tide_id]]',
            ])
            ->orderBy([
                'event_id' => SORT_ASC,
                'tide_id' => SORT_ASC,
            ]);

        $results = [];
        foreach ($select->createCommand($db)->queryAll() as $row) {
            $results[] = [
                'event_id' => TypeHelper::int($row['event_id']),
                'tide_id' => TypeHelper::int($row['tide_id']),
                'golden_eggs' => TypeHelper::int($row['golden_eggs']),
            ];
        }

        return $results;
    }
}
