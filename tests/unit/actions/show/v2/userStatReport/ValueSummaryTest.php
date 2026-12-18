<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\show\v2\userStatReport;

use Codeception\Test\Unit;
use TypeError;
use app\actions\show\v2\userStatReport\ValueSummary;

final class ValueSummaryTest extends Unit
{
    public function testFromRowReadsTheColumnsOfTheValue(): void
    {
        $summary = ValueSummary::fromRow(
            [
                'avg_kill' => '5.5000000000000000',
                'min_kill' => 2,
                'max_kill' => 9,
                'med_kill' => 5.0,
                'mod_kill' => 4,
                'avg_death' => '1.0',
            ],
            'kill',
        );

        // The values are kept as the database returns them, for the formatter
        $this->assertSame('5.5000000000000000', $summary->avg);
        $this->assertSame(2, $summary->min);
        $this->assertSame(9, $summary->max);
        $this->assertSame(5.0, $summary->median);
        $this->assertSame(4, $summary->mode);
    }

    public function testFromRowKeepsNulls(): void
    {
        $summary = ValueSummary::fromRow(
            [
                'avg_special' => null,
                'min_special' => null,
                'max_special' => null,
                'med_special' => null,
                'mod_special' => null,
            ],
            'special',
        );

        $this->assertNull($summary->avg);
        $this->assertNull($summary->min);
        $this->assertNull($summary->max);
        $this->assertNull($summary->median);
        $this->assertNull($summary->mode);
    }

    public function testFromRowRejectsNonNumericValues(): void
    {
        $this->expectException(TypeError::class);
        ValueSummary::fromRow(
            [
                'avg_kill' => 'abc',
                'min_kill' => null,
                'max_kill' => null,
                'med_kill' => null,
                'mod_kill' => null,
            ],
            'kill',
        );
    }
}
