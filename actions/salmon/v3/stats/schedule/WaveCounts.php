<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\salmon\v3\stats\schedule;

use function array_map;
use function array_sum;

/**
 * The waves of a user at a water level (and an event), and their golden eggs
 */
final readonly class WaveCounts
{
    /**
     * @param int $waves The waves played
     * @param int $cleared The waves cleared
     * @param int $totalQuota The sum of the quotas of the golden eggs
     * @param int $totalDelivered The sum of the golden eggs delivered
     */
    public function __construct(
        public int $waves,
        public int $cleared,
        public int $totalQuota,
        public int $totalDelivered,
    ) {
    }

    /**
     * @param non-empty-list<self> $list
     */
    public static function sum(array $list): self
    {
        return new self(
            waves: array_sum(array_map(static fn (self $v): int => $v->waves, $list)),
            cleared: array_sum(array_map(static fn (self $v): int => $v->cleared, $list)),
            totalQuota: array_sum(array_map(static fn (self $v): int => $v->totalQuota, $list)),
            totalDelivered: array_sum(array_map(static fn (self $v): int => $v->totalDelivered, $list)),
        );
    }
}
