<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use DateTimeInterface;
use ValueError;
use app\components\helpers\db\TimestampRange;

final class TimestampRangeTest extends Unit
{
    public function testFromPgsqlReadsTheBoundsOfARange(): void
    {
        $range = TimestampRange::fromPgsql('["2017-08-04 15:00:00+09","2017-08-05 15:00:00+09")');

        $this->assertSame('2017-08-04T15:00:00+09:00', $range->lower->format(DateTimeInterface::ATOM));
        $this->assertSame('2017-08-05T15:00:00+09:00', $range->upper->format(DateTimeInterface::ATOM));
    }

    public function testFromPgsqlAcceptsAnyBracketsAndUnquotedBounds(): void
    {
        $range = TimestampRange::fromPgsql('(2017-08-04 06:00:00+00, 2017-08-05 06:00:00+00]');

        $this->assertSame('2017-08-04T06:00:00+00:00', $range->lower->format(DateTimeInterface::ATOM));
        $this->assertSame('2017-08-05T06:00:00+00:00', $range->upper->format(DateTimeInterface::ATOM));
    }

    public function testFromPgsqlRejectsAValueThatIsNotARange(): void
    {
        $this->expectException(ValueError::class);
        TimestampRange::fromPgsql('2017-08-04 15:00:00+09');
    }

    public function testFromPgsqlRejectsAnUnboundedRange(): void
    {
        $this->expectException(ValueError::class);
        TimestampRange::fromPgsql('["2017-08-04 15:00:00+09",)');
    }
}
