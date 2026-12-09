<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use app\components\helpers\KillRatio;

final class KillRatioTest extends Unit
{
    /**
     * @dataProvider killRatioProvider
     */
    public function testFromCounts(int $kills, int $deaths, ?float $expected): void
    {
        $this->assertSame($expected, KillRatio::fromCounts($kills, $deaths));
    }

    /**
     * @return array<string, array{int, int, float|null}>
     */
    public static function killRatioProvider(): array
    {
        return [
            'typical' => [3, 2, 1.5],
            'no deaths' => [3, 0, 99.99],
            'no kills nor deaths' => [0, 0, null],
            'no kills' => [0, 2, 0.0],
        ];
    }
}
