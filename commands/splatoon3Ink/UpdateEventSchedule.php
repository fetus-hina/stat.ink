<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands\splatoon3Ink;

use DateTimeImmutable;
use DateTimeInterface;
use LogicException;
use RuntimeException;
use UnexpectedValueException;
use Yii;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\splatoon3ink\ScheduleParser;
use app\models\Event3;
use app\models\EventMap3;
use app\models\EventPeriod3;
use app\models\EventSchedule3;
use app\models\Rule3;
use yii\console\ExitCode;
use yii\db\Connection;
use yii\db\Transaction;

use function array_map;
use function count;
use function fwrite;
use function max;
use function min;
use function vfprintf;

use const STDERR;

/**
 * @phpstan-import-type EventSchedule from ScheduleParser
 * @phpstan-import-type Schedules from ScheduleParser
 */
trait UpdateEventSchedule
{
    /**
     * @param Schedules $schedules
     */
    protected function updateEventSchedule(array $schedules): int
    {
        $events = $schedules['event'];

        return Yii::$app->db->transaction(
            function (Connection $db) use ($events): int {
                foreach ($events as $event) {
                    if (!$this->registerEventSchedule($event)) {
                        ($db->transaction ?? throw new LogicException('No active transaction'))
                            ->rollBack();
                        return ExitCode::UNSPECIFIED_ERROR;
                    }
                }

                return ExitCode::OK;
            },
            Transaction::REPEATABLE_READ,
        );
    }

    /**
     * @param EventSchedule $eventData
     */
    private function registerEventSchedule(array $eventData): bool
    {
        $event = $this->registerEventBaseData($eventData);
        $schedule = $this->registerEventSchedule3($event, $eventData);
        $this->registerEventMaps($schedule, $eventData);
        $this->registerEventPeriods($schedule, $eventData);

        return true;
    }

    /**
     * @param EventSchedule $eventData
     */
    private function registerEventBaseData(array $eventData): Event3
    {
        $internalId = $eventData['id'];

        $model = Event3::find()
            ->andWhere(['internal_id' => $internalId])
            ->limit(1)
            ->one();
        if ($model === null) {
            $model = Yii::createObject([
                'class' => Event3::class,
                'internal_id' => $internalId,
            ]);
        }

        $name = $eventData['name'];
        $desc = $eventData['desc'];
        $regu = $eventData['regulation'];

        if (
            $name !== $model->name ||
            $desc !== $model->desc ||
            $regu !== $model->regulation
        ) {
            $model->name = $name;
            $model->desc = $desc;
            $model->regulation = $regu;
            if (!$model->save()) {
                throw new RuntimeException('Failed to save Event3');
            }

            fwrite(STDERR, "Event3 created/updated: $name\n");
        }

        return $model;
    }

    /**
     * @param EventSchedule $data
     */
    private function registerEventSchedule3(Event3 $event, array $data): EventSchedule3
    {
        $periods = $data['periods'];
        if ($periods === []) {
            throw new UnexpectedValueException('Invalid periods');
        }

        $startAt = min(
            array_map(
                static fn (array $period): int => $period['start_at'],
                $periods,
            ),
        );
        $endAt = max(
            array_map(
                static fn (array $period): int => $period['end_at'],
                $periods,
            ),
        );
        if ($startAt === 0 || $endAt === 0) {
            throw new UnexpectedValueException('Invalid periods');
        }

        $rule = Rule3::find()
            ->andWhere(['id' => $data['rule_id']])
            ->limit(1)
            ->one();
        if ($rule === null) {
            throw new UnexpectedValueException('Invalid rule');
        }

        $model = EventSchedule3::find()
            ->andWhere(['start_at' => DateTimeHelper::fromTimestamp($startAt)->format(DateTimeInterface::ATOM)])
            ->limit(1)
            ->one();
        if ($model === null) {
            $model = Yii::createObject([
                'class' => EventSchedule3::class,
            ]);
        }

        if (
            $model->isNewRecord ||
            $model->event_id !== $event->id ||
            $model->rule_id !== $rule->id ||
            new DateTimeImmutable($model->start_at)->getTimestamp() !== $startAt ||
            new DateTimeImmutable($model->end_at)->getTimestamp() !== $endAt
        ) {
            $model->event_id = $event->id;
            $model->rule_id = $rule->id;
            $model->start_at = DateTimeHelper::fromTimestamp($startAt)->format(DateTimeInterface::ATOM);
            $model->end_at = DateTimeHelper::fromTimestamp($endAt)->format(DateTimeInterface::ATOM);
            if (!$model->save()) {
                throw new RuntimeException('Failed to create/update EventSchedule3');
            }

            fwrite(STDERR, "EventSchedule3 created/updated\n");
        }

        return $model;
    }

    /**
     * @param EventSchedule $data
     */
    private function registerEventMaps(EventSchedule3 $schedule, array $data): void
    {
        $mapIds = $data['map_ids'];
        if ($mapIds === []) {
            throw new UnexpectedValueException('Invalid stages');
        }

        // 一致しないデータを消す
        EventMap3::deleteAll(['and',
            ['schedule_id' => $schedule->id],
            ['not', ['map_id' => $mapIds]],
        ]);

        foreach ($mapIds as $mapId) {
            $model = EventMap3::find()
                ->andWhere([
                    'schedule_id' => $schedule->id,
                    'map_id' => $mapId,
                ])
                ->limit(1)
                ->one();
            if ($model === null) {
                $model = Yii::createObject([
                    'class' => EventMap3::class,
                    'schedule_id' => $schedule->id,
                    'map_id' => $mapId,
                ]);
                if (!$model->save()) {
                    throw new RuntimeException("Failed to register EventMap3 ({$schedule->id} / {$mapId})");
                }

                fwrite(STDERR, "Registered EventMap3 ({$schedule->id} / {$mapId})\n");
            }
        }
    }

    /**
     * @param EventSchedule $data
     */
    private function registerEventPeriods(EventSchedule3 $schedule, array $data): void
    {
        $convData = array_map(
            static fn (array $period): array => [
                'start_at' => DateTimeHelper::fromTimestamp($period['start_at'])->format(DateTimeInterface::ATOM),
                'end_at' => DateTimeHelper::fromTimestamp($period['end_at'])->format(DateTimeInterface::ATOM),
            ],
            $data['periods'],
        );

        $timeFilter = ['or'];
        foreach ($convData as $tmp) {
            $timeFilter[] = ['and',
                [
                    'start_at' => $tmp['start_at'],
                    'end_at' => $tmp['end_at'],
                ],
            ];
        }

        $exists = EventPeriod3::find()
            ->andWhere(['and',
                ['schedule_id' => $schedule->id],
                $timeFilter,
            ])
            ->count();
        if ($exists === count($convData)) {
            // OK
            return;
        }

        // 何かが違うので、全部消して作り直す
        EventPeriod3::deleteAll(['schedule_id' => $schedule->id]);
        foreach ($convData as $tmp) {
            $model = Yii::createObject([
                'class' => EventPeriod3::class,
                'schedule_id' => $schedule->id,
                'start_at' => $tmp['start_at'],
                'end_at' => $tmp['end_at'],
            ]);
            if (!$model->save()) {
                throw new RuntimeException('Failed to create EventPeriod');
            }

            vfprintf(STDERR, "Registered EventPeriod: schedule=%s, %s-%s\n", [
                $model->schedule_id,
                $model->start_at,
                $model->end_at,
            ]);
        }
    }
}
