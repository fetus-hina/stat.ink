<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\salmon\v3\stats\schedule;

use Codeception\Test\Unit;
use app\actions\salmon\v3\stats\schedule\EventStats;
use app\actions\salmon\v3\stats\schedule\WaveCounts;

use function array_keys;

final class EventStatsTest extends Unit
{
    public function testFromRowsIndexesByEventThenTide(): void
    {
        $stats = self::stats();

        $this->assertFalse($stats->isEmpty());
        $this->assertSame([0, 5], array_keys($stats->byEvent));
        $this->assertSame([1, 2], array_keys($stats->forEvent(null)));
        $this->assertEquals(new WaveCounts(10, 8, 200, 220), $stats->forEvent(null)[1]);
        $this->assertEquals(new WaveCounts(2, 1, 30, 25), $stats->forEvent(5)[1]);
        $this->assertSame([], $stats->forEvent(9));
    }

    public function testTotals(): void
    {
        $stats = self::stats();

        $this->assertSame(16, $stats->totalWaves());
        $this->assertEquals(new WaveCounts(12, 9, 230, 245), $stats->tideTotal(1));
        $this->assertEquals(new WaveCounts(4, 4, 80, 90), $stats->tideTotal(2));
        $this->assertNull($stats->tideTotal(3));
    }

    public function testEmpty(): void
    {
        $stats = EventStats::fromRows([]);

        $this->assertTrue($stats->isEmpty());
        $this->assertSame(0, $stats->totalWaves());
        $this->assertNull($stats->tideTotal(1));
    }

    private static function stats(): EventStats
    {
        return EventStats::fromRows([
            self::row(tideId: 1, eventId: '0', waves: 10, cleared: 8, quota: 200, delivered: 220),
            self::row(tideId: 2, eventId: '0', waves: 4, cleared: 4, quota: 80, delivered: 90),
            self::row(tideId: 1, eventId: '5', waves: 2, cleared: 1, quota: 30, delivered: 25),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(int $tideId, string $eventId, int $waves, int $cleared, int $quota, int $delivered): array
    {
        return [
            'tide_id' => (string)$tideId,
            'event_id' => $eventId,
            'waves' => (string)$waves,
            'cleared' => (string)$cleared,
            'total_quota' => (string)$quota,
            'total_delivered' => (string)$delivered,
        ];
    }
}
