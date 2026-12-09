<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\show\v3\stats\seasonXPower;

use Codeception\Test\Unit;
use TypeError;
use app\actions\show\v3\stats\seasonXPower\DailyXPower;

final class DailyXPowerTest extends Unit
{
    public function testFromRowReadsDatabaseValues(): void
    {
        $this->assertEquals(
            new DailyXPower(
                ruleId: 2,
                date: '2023-03-01',
                count: 5,
                min: 1800.5,
                max: 1900.0,
                avg: 1850.3,
                maxId: 1234,
                final: null,
            ),
            DailyXPower::fromRow(
                [
                    'rule_id' => '2',
                    'date' => '2023-03-01',
                    'count' => '5',
                    'min' => '1800.5',
                    'max' => '1900.0',
                    'avg' => '1850.3',
                    'max_id' => '1234',
                ],
            ),
        );
    }

    public function testFromRowRejectsMissingValues(): void
    {
        $this->expectException(TypeError::class);
        DailyXPower::fromRow(['rule_id' => '2', 'date' => '2023-03-01']);
    }

    public function testWithFinal(): void
    {
        $daily = self::daily(1, '2023-03-01');
        $withFinal = $daily->withFinal(2100.5);

        $this->assertNull($daily->final);
        $this->assertSame(2100.5, $withFinal->final);
        $this->assertEquals(new DailyXPower(1, '2023-03-01', 1, 2000.0, 2000.0, 2000.0, 1, 2100.5), $withFinal);
    }

    public function testIndexByDateAndRule(): void
    {
        $a = self::daily(1, '2023-03-01');
        $b = self::daily(2, '2023-03-01');
        $c = self::daily(1, '2023-03-02');

        $this->assertSame(
            [
                '2023-03-01' => [1 => $a, 2 => $b],
                '2023-03-02' => [1 => $c],
            ],
            DailyXPower::indexByDateAndRule([$a, $b, $c]),
        );
        $this->assertSame([], DailyXPower::indexByDateAndRule([]));
    }

    private static function daily(int $ruleId, string $date): DailyXPower
    {
        return new DailyXPower($ruleId, $date, 1, 2000.0, 2000.0, 2000.0, 1, null);
    }
}
