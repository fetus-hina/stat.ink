<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\widgets\v3\salmonWaves;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\widgets\v3\salmonWaves\WaveData;

final class WaveDataTest extends Unit
{
    #[DataProvider('provideResults')]
    public function testResultOf(
        bool $isEggstraWork,
        ?int $clearWaves,
        ?bool $clearExtra,
        int $waveNumber,
        ?bool $expected,
    ): void {
        $this->assertSame($expected, WaveData::resultOf($isEggstraWork, $clearWaves, $clearExtra, $waveNumber));
    }

    /**
     * @return array<string, array{bool, ?int, ?bool, int, ?bool}>
     */
    public static function provideResults(): array
    {
        return [
            'unknown clear waves' => [false, null, null, 1, null],
            'cleared' => [false, 2, null, 2, true],
            'failed' => [false, 2, null, 3, false],
            'after the failed wave' => [false, 1, null, 3, null],
            'xtrawave cleared' => [false, 3, true, 4, true],
            'xtrawave failed' => [false, 3, false, 4, false],
            'xtrawave of unknown result' => [false, 3, null, 4, null],
            'no xtrawave after a failure' => [false, 2, null, 4, null],
            'wave 4 of eggstra work cleared' => [true, 5, null, 4, true],
            'wave 4 of eggstra work failed' => [true, 3, null, 4, false],
            'wave 5 of eggstra work cleared' => [true, 5, null, 5, true],
        ];
    }

    public function testTotalDeliveredSkipsUnknownWaves(): void
    {
        $this->assertSame(
            30,
            WaveData::totalDelivered([self::wave(deliv: 10), self::wave(), self::wave(deliv: 20)]),
        );
        $this->assertSame(0, WaveData::totalDelivered([]));
    }

    public function testTotalAppearancesIgnoresTheXtrawave(): void
    {
        $this->assertSame(
            60,
            WaveData::totalAppearances([
                self::wave(apper: 10),
                self::wave(apper: 20),
                self::wave(apper: 30),
                self::wave(apper: 40),
            ]),
        );
        $this->assertSame(10, WaveData::totalAppearances([self::wave(apper: 10), self::wave()]));
    }

    private static function wave(?int $deliv = null, ?int $apper = null): WaveData
    {
        return new WaveData(
            result: null,
            event: null,
            king: null,
            tide: null,
            quota: null,
            deliv: $deliv,
            apper: $apper,
            danger: null,
            specials: [],
        );
    }
}
