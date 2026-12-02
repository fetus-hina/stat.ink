<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\show\v2\userStatSplatfest;

use Codeception\Test\Unit;
use TypeError;
use app\actions\show\v2\userStatSplatfest\FestSummary;

final class FestSummaryTest extends Unit
{
    public function testFromRowKeepsTheTypesOfTheColumns(): void
    {
        $summary = FestSummary::fromRow(self::row());

        $this->assertSame(3, $summary->fest_id);
        $this->assertSame(10, $summary->count);
        $this->assertSame(6, $summary->win);
        $this->assertTrue($summary->is_v4);
        $this->assertSame(55, $summary->kill->total);
        $this->assertSame(0, $summary->kill->min);
        $this->assertSame(4.5, $summary->kill->median);
        $this->assertSame('2.5000000000000000', $summary->kill->stddev);
        $this->assertSame(1234, $summary->clout_normal);
        $this->assertSame('1987.5000000000000000', $summary->fest_power_v4_normal);
    }

    public function testFromRowKeepsNulls(): void
    {
        $summary = FestSummary::fromRow([
            ...self::row(),
            'total_death' => null,
            'clout_pro' => null,
            'fest_power_v1' => null,
        ]);

        $this->assertNull($summary->death->total);
        $this->assertNull($summary->clout_pro);
        $this->assertNull($summary->fest_power_v1);
    }

    public function testFromRowRejectsANonBooleanVersionFlag(): void
    {
        $this->expectException(TypeError::class);

        FestSummary::fromRow([...self::row(), 'is_v4' => 't']);
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(): array
    {
        $row = [
            'fest_id' => 3,
            'count' => 10,
            'win' => 6,
            'lose' => 4,
            'kd_present' => 10,
            'inked_present' => 9,
            'is_v4' => true,
            'clout_normal' => 1234,
            'clout_pro' => 567,
            'fest_power_v1' => null,
            'fest_power_v4_normal' => '1987.5000000000000000',
            'fest_power_v4_pro' => '2100.5',
        ];
        foreach (['kill', 'death', 'inked'] as $name) {
            $row += [
                "total_{$name}" => 55,
                "min_{$name}" => 0,
                "max_{$name}" => 12,
                "median_{$name}" => 4.5,
                "q1_4_{$name}" => 2.0,
                "q3_4_{$name}" => 7.0,
                "pct5_{$name}" => 0.45,
                "pct95_{$name}" => 11.1,
                "stddev_{$name}" => '2.5000000000000000',
            ];
        }

        return $row;
    }
}
