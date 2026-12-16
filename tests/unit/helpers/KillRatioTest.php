<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\helpers\KillRatio;

final class KillRatioTest extends Unit
{
    public function testInfinityIsShownAsANumber(): void
    {
        $this->assertSame(99.99, KillRatio::INFINITY);
    }

    #[DataProvider('killRatioProvider')]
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
            'no deaths' => [3, 0, KillRatio::INFINITY],
            'no kills nor deaths' => [0, 0, null],
            'no kills' => [0, 2, 0.0],
            'at the cap' => [9999, 100, KillRatio::INFINITY],
            'beyond the cap' => [120, 1, KillRatio::INFINITY],
        ];
    }

    #[DataProvider('fromAveragesProvider')]
    public function testFromAverages(float $avgKills, float $avgDeaths, ?float $expected): void
    {
        $this->assertSame($expected, KillRatio::fromAverages($avgKills, $avgDeaths));
    }

    /**
     * @return array<string, array{float, float, float|null}>
     */
    public static function fromAveragesProvider(): array
    {
        return [
            'typical' => [4.5, 3.0, 1.5],
            'no deaths' => [4.5, 0.0, KillRatio::INFINITY],
            'no kills nor deaths' => [0.0, 0.0, null],
            'no kills' => [0.0, 3.0, 0.0],
            'beyond the cap' => [5.0, 0.01, KillRatio::INFINITY],
        ];
    }
}
