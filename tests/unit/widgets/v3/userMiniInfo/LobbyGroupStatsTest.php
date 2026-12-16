<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\widgets\v3\userMiniInfo;

use Codeception\Test\Unit;
use app\components\widgets\v3\userMiniInfo\LobbyGroupStats;
use app\models\Lobby3;
use app\models\LobbyGroup3;
use app\models\UserStat3;

final class LobbyGroupStatsTest extends Unit
{
    public function testGroupByLobbyGroupKeepsTheOrder(): void
    {
        $regular = self::group('regular', 1);
        $bankara = self::group('bankara', 2);
        $turf = self::stat($regular);
        $challenge = self::stat($bankara);
        $open = self::stat($bankara);
        $noLobby = self::stat(null);

        $this->assertEquals(
            [
                new LobbyGroupStats($regular, [$turf]),
                new LobbyGroupStats($bankara, [$challenge, $open]),
                new LobbyGroupStats(null, [$noLobby]),
            ],
            LobbyGroupStats::groupByLobbyGroup([$turf, $challenge, $open, $noLobby]),
        );
        $this->assertSame([], LobbyGroupStats::groupByLobbyGroup([]));
    }

    public function testFlatten(): void
    {
        $a = self::stat(null);
        $b = self::stat(null);
        $c = self::stat(null);

        $this->assertSame(
            [$a, $b, $c],
            LobbyGroupStats::flatten([
                new LobbyGroupStats(self::group('regular', 1), [$a, $b]),
                new LobbyGroupStats(null, [$c]),
            ]),
        );
    }

    public function testDefaultTabKeyPrefersTheActiveGroup(): void
    {
        $groups = [
            new LobbyGroupStats(self::group('regular', 1), []),
            new LobbyGroupStats(self::group('bankara', 3), []),
        ];

        $this->assertSame('regular', LobbyGroupStats::defaultTabKey($groups, 'regular'));
    }

    public function testDefaultTabKeyFallsBackToTheMostImportantGroup(): void
    {
        $groups = [
            new LobbyGroupStats(null, []),
            new LobbyGroupStats(self::group('regular', 1), []),
            new LobbyGroupStats(self::group('bankara', 3), []),
            new LobbyGroupStats(self::group('xmatch', 2), []),
        ];

        $this->assertSame('bankara', LobbyGroupStats::defaultTabKey($groups, null));
        $this->assertSame('bankara', LobbyGroupStats::defaultTabKey($groups, 'private'));
    }

    public function testDefaultTabKeyWithoutGroups(): void
    {
        $this->assertNull(LobbyGroupStats::defaultTabKey([new LobbyGroupStats(null, [])], null));
        $this->assertNull(LobbyGroupStats::defaultTabKey([], null));
    }

    private static function group(string $key, int $importance): LobbyGroup3
    {
        return new LobbyGroup3(['key' => $key, 'importance' => $importance]);
    }

    private static function stat(?LobbyGroup3 $group): UserStat3
    {
        $stat = new UserStat3();
        if ($group !== null) {
            $lobby = new Lobby3();
            $lobby->populateRelation('group', $group);
            $stat->populateRelation('lobby', $lobby);
        } else {
            $stat->populateRelation('lobby', null);
        }

        return $stat;
    }
}
