<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\users;

use TypeError;
use app\components\helpers\TypeHelper;

use function usort;

/**
 * The battles and users of a user agent (all its versions) of Splatoon 2 or 3 in the last 24 hours
 *
 * The IDs are the range of the battles, to narrow the query of the versions.
 */
final readonly class AgentTotal
{
    public function __construct(
        public string $name,
        public int $battles,
        public int $users,
        public int $minId,
        public int $maxId,
    ) {
    }

    /**
     * @param array<array-key, mixed> $row A row of the query, with name, battles, users, min_id and max_id
     * @throws TypeError if a column is missing or of a wrong type
     */
    public static function fromRow(array $row): self
    {
        return new self(
            TypeHelper::string($row['name'] ?? null),
            TypeHelper::int($row['battles'] ?? null),
            TypeHelper::int($row['users'] ?? null),
            TypeHelper::int($row['min_id'] ?? null),
            TypeHelper::int($row['max_id'] ?? null),
        );
    }

    /**
     * Sorts the agents by battles, then users, in descending order
     *
     * On a tie, the agent whose first battle came later comes first.
     *
     * @param array<self> $list
     * @return list<self>
     */
    public static function sort(array $list): array
    {
        usort(
            $list,
            static fn (self $a, self $b): int => [$b->battles, $b->users, $b->minId]
                <=> [$a->battles, $a->users, $a->minId],
        );
        return $list;
    }
}
