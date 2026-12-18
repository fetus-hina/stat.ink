<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\entire\knockout2;

use Codeception\Test\Unit;
use TypeError;
use app\actions\entire\knockout2\StageRuleKnockouts;

final class StageRuleKnockoutsTest extends Unit
{
    public function testFromRowReadsTheColumns(): void
    {
        $stats = StageRuleKnockouts::fromRow(self::row());

        $this->assertSame('area', $stats->rule);
        $this->assertSame('battera', $stats->map);
        $this->assertSame(100, $stats->count->battles);
        $this->assertSame(40, $stats->count->knockouts);
        $this->assertSame(250.4, $stats->avgGameTime);
        $this->assertSame(180.5, $stats->avgKnockoutTime);
    }

    public function testFromRowKeepsNullAverages(): void
    {
        $stats = StageRuleKnockouts::fromRow([
            ...self::row(),
            'knockouts' => 0,
            'avg_game_time' => null,
            'avg_knockout_time' => null,
        ]);

        $this->assertNull($stats->avgGameTime);
        $this->assertNull($stats->avgKnockoutTime);
    }

    public function testFromRowRejectsMissingValues(): void
    {
        $this->expectException(TypeError::class);
        StageRuleKnockouts::fromRow([...self::row(), 'battles' => null]);
    }

    public function testAvgGameSecondsRoundsTheAverage(): void
    {
        $seconds = static fn (mixed $time): ?int => StageRuleKnockouts::fromRow([
            ...self::row(),
            'avg_game_time' => $time,
        ])->avgGameSeconds();

        $this->assertSame(250, $seconds('250.4'));
        $this->assertSame(251, $seconds('250.5'));
        $this->assertNull($seconds('0.4'));
        $this->assertNull($seconds(null));
    }

    public function testAvgKnockoutSecondsIsOnlyForAKnockoutBeforeTheEnd(): void
    {
        $seconds = static fn (mixed $time): ?int => StageRuleKnockouts::fromRow([
            ...self::row(),
            'avg_knockout_time' => $time,
        ])->avgKnockoutSeconds();

        $this->assertSame(181, $seconds('180.5'));
        $this->assertSame(299, $seconds('299.4'));
        // A battle without a knockout lasts 5 minutes
        $this->assertNull($seconds('299.5'));
        $this->assertNull($seconds('0.4'));
        $this->assertNull($seconds(null));
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(): array
    {
        return [
            'rule' => 'area',
            'map' => 'battera',
            'battles' => 100,
            'knockouts' => 40,
            'avg_game_time' => '250.4',
            'avg_knockout_time' => '180.5',
        ];
    }
}
