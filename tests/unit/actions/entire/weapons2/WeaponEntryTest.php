<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\entire\weapons2;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\actions\entire\weapons2\WeaponEntry;

final class WeaponEntryTest extends Unit
{
    #[DataProvider('inkPerformanceProvider')]
    public function testInkPerformance(float $avgInked, float $avgDeath, ?float $expected): void
    {
        $actual = WeaponEntry::inkPerformance($avgInked, $avgDeath);
        if ($expected === null) {
            $this->assertNull($actual);
        } else {
            $this->assertEqualsWithDelta($expected, $actual, 1e-9);
        }
    }

    /**
     * @return array<string, array{float, float, float|null}>
     */
    public static function inkPerformanceProvider(): array
    {
        return [
            'typical' => [1350.0, 5.0, 1350.0 / (9 * 15)],
            'no deaths' => [1000.0, 0.0, null],
            '20 deaths (zero denominator)' => [1000.0, 20.0, null],
            'over 20 deaths (negative denominator)' => [1000.0, 25.0, null],
        ];
    }
}
