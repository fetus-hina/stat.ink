<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\splatoon3ink;

use app\components\helpers\TypeHelper;
use app\components\helpers\splatoon3ink\scheduleParser\Event;
use app\components\helpers\splatoon3ink\scheduleParser\Festivals;
use app\components\helpers\splatoon3ink\scheduleParser\Matches;
use app\components\helpers\splatoon3ink\scheduleParser\Salmon;
use app\models\SalmonKing3;
use app\models\SalmonRandom3;
use app\models\SalmonWeapon3;
use yii\helpers\ArrayHelper;

/**
 * Parses the JSON from splatoon3.ink
 *
 * The JSON is external data, so each value is checked for its type. A value of an unexpected type
 * throws TypeError, except where noted.
 *
 * @phpstan-type MatchSchedule array{period: int, rule_id: int|null, map_ids: array<int|null>}
 * @phpstan-type EventPeriod array{start_at: int, end_at: int}
 * @phpstan-type EventSchedule array{
 *   id: string,
 *   name: string,
 *   desc: string|null,
 *   regulation: string|null,
 *   rule_id: int,
 *   map_ids: array<int>,
 *   periods: array<EventPeriod>,
 * }
 * @phpstan-type SalmonSchedule array{
 *   startAt: int,
 *   endAt: int,
 *   map_id: int|null,
 *   king: SalmonKing3|null,
 *   weapons: array<SalmonWeapon3|SalmonRandom3|null>,
 *   is_random_map: bool,
 * }
 * @phpstan-type Schedules array{
 *   regular: list<MatchSchedule>,
 *   bankara_open: list<MatchSchedule>,
 *   bankara_challenge: list<MatchSchedule>,
 *   xmatch: list<MatchSchedule>,
 *   event: list<EventSchedule>,
 *   splatfest_open: list<MatchSchedule>,
 *   splatfest_challenge: list<MatchSchedule>,
 *   salmon_regular: list<SalmonSchedule>,
 *   salmon_bigrun: list<SalmonSchedule>,
 *   salmon_eggstra: list<SalmonSchedule>,
 * }
 * @phpstan-type FestivalTeam array{name: string, color: string}
 * @phpstan-type Festival array{
 *   title: string,
 *   startAt: int,
 *   endAt: int,
 *   teams: array{alpha: FestivalTeam, bravo: FestivalTeam, charlie: FestivalTeam},
 *   regions: list<string>,
 * }
 */
final class ScheduleParser
{
    use Event;
    use Festivals;
    use Matches;
    use Salmon;

    /**
     * @param array<mixed> $json
     * @return Schedules
     */
    public static function parseAll(array $json): array
    {
        // keys are lobby3.key
        return [
            'regular' => self::regularMatch(
                TypeHelper::array(ArrayHelper::getValue($json, 'data.regularSchedules.nodes')),
            ),
            'bankara_open' => self::bankaraOpen(
                TypeHelper::array(ArrayHelper::getValue($json, 'data.bankaraSchedules.nodes')),
            ),
            'bankara_challenge' => self::bankaraChallenge(
                TypeHelper::array(ArrayHelper::getValue($json, 'data.bankaraSchedules.nodes')),
            ),
            'xmatch' => self::xMatch(
                TypeHelper::array(ArrayHelper::getValue($json, 'data.xSchedules.nodes')),
            ),
            'event' => self::event(
                TypeHelper::array(ArrayHelper::getValue($json, 'data.eventSchedules.nodes')),
            ),
            'splatfest_open' => self::splatfestOpen(
                TypeHelper::array(ArrayHelper::getValue($json, 'data.festSchedules.nodes')),
            ),
            'splatfest_challenge' => self::splatfestChallenge(
                TypeHelper::array(ArrayHelper::getValue($json, 'data.festSchedules.nodes')),
            ),
            'salmon_regular' => self::salmon(
                TypeHelper::array(ArrayHelper::getValue($json, 'data.coopGroupingSchedule.regularSchedules.nodes')),
                isBigRun: false,
            ),
            'salmon_bigrun' => self::salmon(
                TypeHelper::array(ArrayHelper::getValue($json, 'data.coopGroupingSchedule.bigRunSchedules.nodes')),
                isBigRun: true,
            ),
            'salmon_eggstra' => self::salmon(
                TypeHelper::array(ArrayHelper::getValue($json, 'data.coopGroupingSchedule.teamContestSchedules.nodes')),
                isBigRun: false,
            ),
        ];
    }

    /**
     * @param array<mixed> $json
     * @return array<string, Festival>
     */
    public static function parseFestivals(array $json): array
    {
        return self::festivals($json);
    }
}
