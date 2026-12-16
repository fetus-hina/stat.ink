<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\helpers\BattleIdRange;

final class BattleIdRangeTest extends Unit
{
    public function testRowIsConvertedToTypedRange(): void
    {
        // PDO returns the aggregates as strings
        $this->assertEquals(
            new BattleIdRange(100, 149, '2024-01-02 03:04:05+09', '2024-02-03 04:05:06+09'),
            BattleIdRange::fromRow([
                'min_id' => '100',
                'max_id' => '149',
                'min_at' => '2024-01-02 03:04:05+09',
                'max_at' => '2024-02-03 04:05:06+09',
            ]),
        );
    }

    public function testNoRowIsNull(): void
    {
        $this->assertNull(BattleIdRange::fromRow(false));
    }

    public function testNullAggregatesAreNull(): void
    {
        // MIN()/MAX() over no battles
        $this->assertNull(BattleIdRange::fromRow([
            'min_id' => null,
            'max_id' => null,
            'min_at' => null,
            'max_at' => null,
        ]));
    }

    public function testNonIntegerIdIsNull(): void
    {
        $this->assertNull(BattleIdRange::fromRow([
            'min_id' => 'abc',
            'max_id' => '149',
            'min_at' => '2024-01-02 03:04:05+09',
            'max_at' => '2024-02-03 04:05:06+09',
        ]));
    }

    #[DataProvider('provideHasValidIds')]
    public function testHasValidIds(int $minId, int $maxId, bool $expected): void
    {
        $range = new BattleIdRange($minId, $maxId, '2024-01-02 03:04:05+09', '2024-02-03 04:05:06+09');
        $this->assertSame($expected, $range->hasValidIds());
    }

    /**
     * @return array<string, array{int, int, bool}>
     */
    public static function provideHasValidIds(): array
    {
        return [
            'valid' => [100, 149, true],
            'one battle' => [1, 1, true],
            'zero min' => [0, 149, false],
            'zero max' => [100, 0, false],
            'negative' => [-1, 149, false],
        ];
    }
}
