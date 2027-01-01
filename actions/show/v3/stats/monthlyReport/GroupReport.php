<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats\monthlyReport;

use app\components\helpers\Battle3WinLoseStats;
use app\models\Lobby3;
use app\models\LobbyGroup3;

use function array_map;
use function array_values;

/**
 * The battles of a month in a lobby group, including private battles and battles without the rule or the stage
 */
final readonly class GroupReport
{
    /**
     * @param Lobby3|null $firstLobby The first lobby of the group in the details, null when it has none
     * @param Battle3WinLoseStats|null $stats null when the group has no battles
     */
    public function __construct(
        public LobbyGroup3 $group,
        public ?Lobby3 $firstLobby,
        public ?Battle3WinLoseStats $stats,
    ) {
    }

    /**
     * Builds the summary of the report by lobby group
     *
     * Every battle of a group is counted, including private battles and battles without the rule or the stage.
     *
     * @param array<LobbyGroup3> $groups The groups in the order to show
     * @param list<Row> $rows
     * @param list<LobbyReport> $lobbies The details, sorted by the group and the lobby (see LobbyReport::buildList())
     * @return list<self>
     */
    public static function buildList(array $groups, array $rows, array $lobbies): array
    {
        /** @var array<int, list<Battle3WinLoseStats>> $statsByGroup */
        $statsByGroup = [];
        foreach ($rows as $row) {
            $statsByGroup[(int)$row->lobby->group_id][] = $row->stats;
        }

        // $lobbies is sorted by the group, then by the lobby, so the first match is the first section of the group
        /** @var array<int, Lobby3> $firstLobbies */
        $firstLobbies = [];
        foreach ($lobbies as $lobbyReport) {
            $firstLobbies[(int)$lobbyReport->lobby->group_id] ??= $lobbyReport->lobby;
        }

        return array_values(
            array_map(
                static fn (LobbyGroup3 $group): self => new self(
                    group: $group,
                    firstLobby: $firstLobbies[(int)$group->id] ?? null,
                    stats: isset($statsByGroup[(int)$group->id])
                        ? Battle3WinLoseStats::sum($statsByGroup[(int)$group->id])
                        : null,
                ),
                $groups,
            ),
        );
    }
}
