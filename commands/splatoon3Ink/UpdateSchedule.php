<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands\splatoon3Ink;

use LogicException;
use Throwable;
use UnexpectedValueException;
use Yii;
use app\components\helpers\db\DeleteResult;
use app\components\helpers\splatoon3ink\ScheduleParser;
use app\models\Lobby3;
use app\models\Schedule3;
use app\models\ScheduleMap3;
use yii\console\ExitCode;
use yii\db\Connection;
use yii\db\Transaction;

use function array_filter;
use function array_map;
use function array_values;
use function fwrite;
use function sort;
use function vfprintf;

use const STDERR;

/**
 * @phpstan-import-type MatchSchedule from ScheduleParser
 * @phpstan-import-type Schedules from ScheduleParser
 */
trait UpdateSchedule
{
    /**
     * @param Schedules $schedules
     */
    protected function updateSchedule(array $schedules): int
    {
        // The keys are lobby3.key. Keep this in sync with the match schedules of ScheduleParser::parseAll()
        $lobbySchedules = [
            'regular' => $schedules['regular'],
            'bankara_open' => $schedules['bankara_open'],
            'bankara_challenge' => $schedules['bankara_challenge'],
            'xmatch' => $schedules['xmatch'],
            'splatfest_open' => $schedules['splatfest_open'],
            'splatfest_challenge' => $schedules['splatfest_challenge'],
        ];

        return Yii::$app->db->transaction(
            function (Connection $db) use ($lobbySchedules): int {
                foreach ($lobbySchedules as $lobbyKey => $scheduleData) {
                    $lobby = Lobby3::find()
                        ->andWhere(['key' => $lobbyKey])
                        ->limit(1)
                        ->one();
                    if ($lobby !== null) {
                        if (!$this->registerSchedules($lobby, $scheduleData)) {
                            ($db->transaction ?? throw new LogicException('No active transaction'))
                                ->rollBack();
                            return ExitCode::UNSPECIFIED_ERROR;
                        }
                    }
                }

                return ExitCode::OK;
            },
            Transaction::REPEATABLE_READ,
        );
    }

    /**
     * @param list<MatchSchedule> $schedules
     */
    private function registerSchedules(Lobby3 $lobby, array $schedules): bool
    {
        foreach ($schedules as $schedule) {
            if (
                !$this->registerSchedule(
                    $lobby,
                    $schedule['period'],
                    $schedule['rule_id'] ?? throw new UnexpectedValueException(
                        "Unknown rule, lobby={$lobby->key}, period={$schedule['period']}",
                    ),
                    $schedule['map_ids'],
                )
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<int|null> $mapIds
     */
    private function registerSchedule(Lobby3 $lobby, int $period, int $ruleId, array $mapIds): bool
    {
        return Yii::$app->db->transaction(
            function (Connection $db) use ($lobby, $period, $ruleId, $mapIds): bool {
                // 既にデータが正しく保存されている
                if ($this->isScheduleRegistered($lobby, $period, $ruleId, $mapIds)) {
                    return true;
                }

                if (
                    $this->cleanUpSchedule($lobby, $period) &&
                    $this->registerScheduleImpl($lobby, $period, $ruleId, $mapIds)
                ) {
                    vfprintf(STDERR, "Schedule registered, lobby=%s, period=%d\n", [
                        $lobby->key,
                        $period,
                    ]);

                    return true;
                }

                ($db->transaction ?? throw new LogicException('No active transaction'))

                    ->rollBack();
                return false;
            },
        );
    }

    /**
     * @param array<int|null> $mapIds
     */
    private function isScheduleRegistered(Lobby3 $lobby, int $period, int $ruleId, array $mapIds): bool
    {
        $schedule = Schedule3::find()
            ->andWhere([
                'lobby_id' => $lobby->id,
                'period' => $period,
            ])
            ->limit(1)
            ->one();
        if ($schedule === null) {
            // 完全にデータなし
            return false;
        }

        // ルールが違う
        if ($schedule->rule_id !== $ruleId) {
            return false;
        }

        // マップが違う
        $mapIds = array_values(
            array_filter(
                $mapIds,
                static fn (?int $value): bool => $value !== null,
            ),
        );
        $registeredMapIds = array_values(
            array_filter(
                array_map(
                    static fn (ScheduleMap3 $model): ?int => $model->map_id,
                    $schedule->scheduleMap3s,
                ),
                static fn (?int $value): bool => $value !== null,
            ),
        );
        sort($mapIds);
        sort($registeredMapIds);

        return $mapIds === $registeredMapIds;
    }

    private function cleanUpSchedule(Lobby3 $lobby, int $period): bool
    {
        $schedule = Schedule3::find()
            ->andWhere([
                'lobby_id' => $lobby->id,
                'period' => $period,
            ])
            ->limit(1)
            ->one();
        if ($schedule === null) {
            return true;
        }

        vfprintf(STDERR, "Clean up schedule, lobby=%s, period=%d\n", [
            $lobby->key,
            $period,
        ]);

        try {
            foreach ($schedule->scheduleMap3s as $map) {
                if (!DeleteResult::isDeleted($map->delete())) {
                    return false;
                }
            }

            if (!DeleteResult::isDeleted($schedule->delete())) {
                return false;
            }
        } catch (Throwable $e) {
            return false;
        }

        return true;
    }

    /**
     * @param array<int|null> $mapIds
     */
    private function registerScheduleImpl(Lobby3 $lobby, int $period, int $ruleId, array $mapIds): bool
    {
        $schedule = Yii::createObject([
            'class' => Schedule3::class,
            'period' => $period,
            'lobby_id' => $lobby->id,
            'rule_id' => $ruleId,
        ]);
        if (!$schedule->save()) {
            fwrite(STDERR, "Failed to create schedule3 data\n");
            return false;
        }

        foreach ($mapIds as $mapId) {
            $map = Yii::createObject([
                'class' => ScheduleMap3::class,
                'schedule_id' => $schedule->id,
                'map_id' => $mapId,
            ]);
            if (!$map->save()) {
                fwrite(STDERR, "Failed to create schedule_map3 data\n");
                return false;
            }
        }

        return true;
    }
}
