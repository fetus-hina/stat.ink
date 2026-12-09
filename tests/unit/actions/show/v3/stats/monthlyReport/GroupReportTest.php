<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\show\v3\stats\monthlyReport;

use Codeception\Test\Unit;
use Override;
use app\actions\show\v3\stats\monthlyReport\GroupReport;
use app\actions\show\v3\stats\monthlyReport\LobbyReport;
use app\actions\show\v3\stats\monthlyReport\Row;
use app\components\helpers\Battle3WinLoseStats;
use app\models\Lobby3;
use app\models\LobbyGroup3;
use app\models\Map3;
use app\models\Rule3;

use function array_map;

final class GroupReportTest extends Unit
{
    private LobbyGroup3 $groupA;
    private LobbyGroup3 $groupB;
    private LobbyGroup3 $groupPrivate;
    private Lobby3 $lobbyA1;
    private Lobby3 $lobbyA2;
    private Lobby3 $lobbyB;
    private Lobby3 $lobbyPrivate;
    private Rule3 $ruleA;
    private Rule3 $ruleB;
    private Map3 $mapA;
    private Map3 $mapB;

    #[Override]
    protected function _before(): void
    {
        $this->groupA = new LobbyGroup3(['id' => 1, 'key' => 'group-a', 'name' => 'Group A', 'rank' => 10]);
        $this->groupB = new LobbyGroup3(['id' => 2, 'key' => 'group-b', 'name' => 'Group B', 'rank' => 20]);
        $this->groupPrivate = new LobbyGroup3(['id' => 3, 'key' => 'private', 'name' => 'Private', 'rank' => 30]);
        $this->lobbyA1 = self::lobby(1, 'lobby-a1', 10, $this->groupA);
        $this->lobbyA2 = self::lobby(2, 'lobby-a2', 20, $this->groupA);
        $this->lobbyB = self::lobby(3, 'lobby-b', 5, $this->groupB);
        $this->lobbyPrivate = self::lobby(4, 'lobby-private', 1, $this->groupPrivate);
        $this->ruleA = new Rule3(['id' => 1, 'key' => 'rule-a', 'name' => 'Rule A', 'rank' => 10]);
        $this->ruleB = new Rule3(['id' => 2, 'key' => 'rule-b', 'name' => 'Rule B', 'rank' => 20]);
        $this->mapA = new Map3(['id' => 1, 'key' => 'map-a', 'name' => 'Map A']);
        $this->mapB = new Map3(['id' => 2, 'key' => 'map-b', 'name' => 'Map B']);
    }

    public function testGroupsSumEveryBattleOfTheGroup(): void
    {
        $rows = [
            new Row($this->lobbyA1, $this->ruleA, $this->mapA, self::stats(2, 1)),
            new Row($this->lobbyA2, null, null, self::stats(3, 3)),
            new Row($this->lobbyPrivate, $this->ruleA, $this->mapA, self::stats(4, 0)),
        ];

        $groups = GroupReport::buildList(
            [$this->groupA, $this->groupB, $this->groupPrivate],
            $rows,
            [
                new LobbyReport($this->lobbyA1, []),
                new LobbyReport($this->lobbyA2, []),
            ],
        );

        $this->assertSame(
            ['group-a', 'group-b', 'private'],
            array_map(static fn (GroupReport $report): string => $report->group->key, $groups),
        );

        $this->assertSame(5, $groups[0]->stats?->battles);
        $this->assertSame(4, $groups[0]->stats?->wins);
        $this->assertSame('lobby-a1', $groups[0]->firstLobby?->key);

        $this->assertNull($groups[1]->stats);
        $this->assertNull($groups[1]->firstLobby);

        // Private battles are counted in their group, but have no section in the details
        $this->assertSame(4, $groups[2]->stats?->battles);
        $this->assertNull($groups[2]->firstLobby);
    }

    private static function lobby(int $id, string $key, int $rank, LobbyGroup3 $group): Lobby3
    {
        $lobby = new Lobby3(['id' => $id, 'key' => $key, 'name' => $key, 'rank' => $rank, 'group_id' => $group->id]);
        $lobby->populateRelation('group', $group);
        return $lobby;
    }

    private static function stats(int $battles, int $wins): Battle3WinLoseStats
    {
        return new Battle3WinLoseStats(
            canKnockout: false,
            winKnockout: 0,
            winTime: $wins,
            winUnknown: 0,
            loseKnockout: 0,
            loseTime: $battles - $wins,
            loseUnknown: 0,
        );
    }
}
