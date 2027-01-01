<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

/**
 * The IDs and the times of the first and the last of the "last N battles"
 *
 * The times are the strings of the database.
 */
final readonly class BattleIdRange
{
    public function __construct(
        public int $minId,
        public int $maxId,
        public string $minAt,
        public string $maxAt,
    ) {
    }

    /**
     * Converts a row of MIN() and MAX() of the IDs (min_id, max_id) and the times (min_at, max_at)
     *
     * Returns null when there is no row, or when the aggregates are NULL (no battles).
     *
     * @param array<array-key, mixed>|false $row
     */
    public static function fromRow(array|false $row): ?self
    {
        if ($row === false) {
            return null;
        }

        // The aggregates are NULL when there are no battles
        $minId = TypeHelper::intOrNull($row['min_id'] ?? null);
        $maxId = TypeHelper::intOrNull($row['max_id'] ?? null);
        $minAt = TypeHelper::stringOrNull($row['min_at'] ?? null);
        $maxAt = TypeHelper::stringOrNull($row['max_at'] ?? null);
        if ($minId === null || $maxId === null || $minAt === null || $maxAt === null) {
            return null;
        }

        return new self($minId, $maxId, $minAt, $maxAt);
    }

    /**
     * Whether both IDs are those of battles (1 or more)
     */
    public function hasValidIds(): bool
    {
        return $this->minId >= 1 && $this->maxId >= 1;
    }
}
