<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\v3\userMiniInfo;

use app\models\LobbyGroup3;
use app\models\UserStat3;

use function array_map;
use function array_merge;
use function array_values;

/**
 * The stats of a user in the lobbies of a lobby group of Splatoon 3, as UserMiniInfo3 shows them in a tab
 */
final readonly class LobbyGroupStats
{
    /**
     * @param LobbyGroup3|null $group null for the stats without a lobby
     * @param list<UserStat3> $stats
     */
    public function __construct(
        public ?LobbyGroup3 $group,
        public array $stats,
    ) {
    }

    /**
     * Groups the stats by their lobby groups, in the order the groups first appear in the list
     *
     * @param array<UserStat3> $statsList
     * @return list<self>
     */
    public static function groupByLobbyGroup(array $statsList): array
    {
        /** @var array<string, array{?LobbyGroup3, list<UserStat3>}> $groups */
        $groups = [];
        foreach ($statsList as $stats) {
            $group = $stats->lobby?->group;
            $key = $group->key ?? '';
            $groups[$key] ??= [$group, []];
            $groups[$key][1][] = $stats;
        }

        return array_values(array_map(
            static fn (array $item): self => new self($item[0], $item[1]),
            $groups,
        ));
    }

    /**
     * @param list<self> $groups
     * @return list<UserStat3>
     */
    public static function flatten(array $groups): array
    {
        return array_merge([], ...array_map(static fn (self $group): array => $group->stats, $groups));
    }

    /**
     * Returns the key of the lobby group whose tab opens first: the group of the active lobby if the
     * user has its stats, or else the most important group
     *
     * @param list<self> $groups
     */
    public static function defaultTabKey(array $groups, ?string $activeGroupKey): ?string
    {
        $result = null;
        $importance = -1;
        foreach ($groups as $item) {
            $group = $item->group;
            if ($group === null) {
                continue;
            }

            if ($group->key === $activeGroupKey) {
                return $group->key;
            }

            if ($group->importance > $importance) {
                $result = $group->key;
                $importance = $group->importance;
            }
        }

        return $result;
    }
}
