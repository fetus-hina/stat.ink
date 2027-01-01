<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\salmon\v3\stats\schedule;

use TypeError;
use app\components\helpers\TypeHelper;

use function array_map;
use function array_sum;

/**
 * The waves of a user by event and water level
 */
final readonly class EventStats
{
    /**
     * @param array<int, array<int, WaveCounts>> $byEvent `[eventId => [tideId => counts]]`, 0 for no event
     */
    public function __construct(
        public array $byEvent,
    ) {
    }

    /**
     * @param array<array<mixed>> $rows The rows of the query, with event_id 0 for no event
     * @throws TypeError
     */
    public static function fromRows(array $rows): self
    {
        $byEvent = [];
        foreach ($rows as $row) {
            $byEvent[TypeHelper::int($row['event_id'] ?? null)][TypeHelper::int($row['tide_id'] ?? null)] = new WaveCounts(
                waves: TypeHelper::int($row['waves'] ?? null),
                cleared: TypeHelper::int($row['cleared'] ?? null),
                totalQuota: TypeHelper::int($row['total_quota'] ?? null),
                totalDelivered: TypeHelper::int($row['total_delivered'] ?? null),
            );
        }

        return new self($byEvent);
    }

    public function isEmpty(): bool
    {
        return $this->byEvent === [];
    }

    /**
     * Returns the counts of an event by water level
     *
     * @param int|null $eventId null for no event
     * @return array<int, WaveCounts> `[tideId => counts]`
     */
    public function forEvent(?int $eventId): array
    {
        return $this->byEvent[$eventId ?? 0] ?? [];
    }

    /**
     * Returns the waves of all events and water levels
     */
    public function totalWaves(): int
    {
        $total = 0;
        foreach ($this->byEvent as $byTide) {
            $total += array_sum(array_map(static fn (WaveCounts $v): int => $v->waves, $byTide));
        }

        return $total;
    }

    /**
     * Returns the counts of a water level in all events, or null when it has no waves
     */
    public function tideTotal(int $tideId): ?WaveCounts
    {
        $list = [];
        foreach ($this->byEvent as $byTide) {
            if (isset($byTide[$tideId])) {
                $list[] = $byTide[$tideId];
            }
        }

        return $list === [] ? null : WaveCounts::sum($list);
    }
}
