<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use app\components\helpers\Battle;

final class BattleRangeTest extends Unit
{
    public function testRowIsConvertedToTypedRange(): void
    {
        // PDO returns the aggregates as strings
        $this->assertSame(
            [
                'min_id' => 100,
                'max_id' => 149,
                'min_at' => '2024-01-02 03:04:05+09',
                'max_at' => '2024-02-03 04:05:06+09',
            ],
            Battle::toBattleRange([
                'min_id' => '100',
                'max_id' => '149',
                'min_at' => '2024-01-02 03:04:05+09',
                'max_at' => '2024-02-03 04:05:06+09',
            ]),
        );
    }

    public function testNoRowIsNull(): void
    {
        $this->assertNull(Battle::toBattleRange(false));
    }

    public function testNullAggregatesAreNull(): void
    {
        // MIN()/MAX() over no battles
        $this->assertNull(Battle::toBattleRange([
            'min_id' => null,
            'max_id' => null,
            'min_at' => null,
            'max_at' => null,
        ]));
    }

    public function testNonIntegerIdIsNull(): void
    {
        $this->assertNull(Battle::toBattleRange([
            'min_id' => 'abc',
            'max_id' => '149',
            'min_at' => '2024-01-02 03:04:05+09',
            'max_at' => '2024-02-03 04:05:06+09',
        ]));
    }
}
