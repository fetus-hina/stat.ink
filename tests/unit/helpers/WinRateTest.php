<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\helpers\WinRate;

final class WinRateTest extends Unit
{
    #[DataProvider('winRateProvider')]
    public function testFromCounts(int $wins, int $battles, ?float $expected): void
    {
        $this->assertSame($expected, WinRate::fromCounts($wins, $battles));
    }

    /**
     * @return array<string, array{int, int, float|null}>
     */
    public static function winRateProvider(): array
    {
        return [
            'typical' => [3, 4, 0.75],
            'no wins' => [0, 4, 0.0],
            'all wins' => [4, 4, 1.0],
            'no battles' => [0, 0, null],
        ];
    }
}
