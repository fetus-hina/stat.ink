<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\splatoon3ink\scheduleParser;

use Throwable;
use app\components\helpers\TypeHelper;
use app\components\helpers\splatoon3ink\ScheduleParser;
use app\models\Map3;
use app\models\Map3Alias;
use app\models\Rule3;
use app\models\Rule3Alias;
use app\models\api\v3\postBattle\TypeHelperTrait;
use yii\helpers\ArrayHelper;

use function array_filter;
use function array_map;
use function array_values;
use function fwrite;
use function strtolower;

use const STDERR;

/**
 * @phpstan-import-type EventSchedule from ScheduleParser
 */
trait Event
{
    use Common;
    use TypeHelperTrait;

    /**
     * @param array<mixed> $nodes
     * @return list<EventSchedule>
     */
    protected static function event(array $nodes): array
    {
        return array_values(array_filter(array_map(
            static fn (mixed $schedule): ?array => self::processEventSchedule(TypeHelper::array($schedule)),
            $nodes,
        ), static fn (mixed $v): bool => $v !== null));
    }

    /**
     * Returns null when the content of the schedule is invalid
     *
     * @param array<mixed> $schedule
     * @return EventSchedule|null
     */
    private static function processEventSchedule(array $schedule): ?array
    {
        try {
            return [
                'id' => TypeHelper::string(
                    ArrayHelper::getValue($schedule, 'leagueMatchSetting.leagueMatchEvent.id'),
                ),
                'name' => TypeHelper::string(
                    ArrayHelper::getValue($schedule, 'leagueMatchSetting.leagueMatchEvent.name'),
                ),
                'desc' => TypeHelper::stringOrNull(
                    ArrayHelper::getValue($schedule, 'leagueMatchSetting.leagueMatchEvent.desc'),
                ),
                'regulation' => TypeHelper::stringOrNull(
                    ArrayHelper::getValue(
                        $schedule,
                        'leagueMatchSetting.leagueMatchEvent.regulation',
                    ),
                ),
                'rule_id' => TypeHelper::int(
                    self::key2id(
                        ArrayHelper::getValue($schedule, 'leagueMatchSetting.vsRule.rule')
                            |> TypeHelper::string(...)
                            |> strtolower(...),
                        Rule3::class,
                        Rule3Alias::class,
                        'rule_id',
                    ),
                ),
                'map_ids' => array_map(
                    static fn (mixed $stage): int => TypeHelper::int(
                        self::key2id(
                            (string)TypeHelper::int(
                                ArrayHelper::getValue(TypeHelper::array($stage), 'vsStageId'),
                            ),
                            Map3::class,
                            Map3Alias::class,
                            'map_id',
                        ),
                    ),
                    TypeHelper::array(ArrayHelper::getValue($schedule, 'leagueMatchSetting.vsStages')),
                ),
                'periods' => array_map(
                    static fn (mixed $period): array => [
                        'start_at' => self::parseTimestamp(
                            TypeHelper::string(
                                ArrayHelper::getValue(TypeHelper::array($period), 'startTime'),
                            ),
                        ),
                        'end_at' => self::parseTimestamp(
                            TypeHelper::string(
                                ArrayHelper::getValue(TypeHelper::array($period), 'endTime'),
                            ),
                        ),
                    ],
                    TypeHelper::array(ArrayHelper::getValue($schedule, 'timePeriods')),
                ),
            ];
        } catch (Throwable $e) {
            fwrite(STDERR, __METHOD__ . '(): Exception: ' . $e->getMessage() . "\n");
            return null;
        }
    }
}
