<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\formatters\api\v3;

use Codeception\Test\Unit;
use DateTimeImmutable;
use app\components\formatters\api\v3\DateTimeApiFormatter;
use app\components\helpers\JsonTime;
use yii\base\InvalidArgumentException;

final class DateTimeApiFormatterTest extends Unit
{
    public function testNullIsNull(): void
    {
        $this->assertNull(DateTimeApiFormatter::toJson(null));
    }

    public function testUnixTimeIsInUtc(): void
    {
        $this->assertJsonTime(1609556645, '2021-01-02T03:04:05+00:00', DateTimeApiFormatter::toJson(1609556645));
    }

    public function testDateTimeIsConvertedToUtcInSeconds(): void
    {
        $this->assertJsonTime(
            1609556645,
            '2021-01-02T03:04:05+00:00',
            DateTimeApiFormatter::toJson(new DateTimeImmutable('2021-01-02T12:04:05.75+09:00')),
        );
    }

    public function testStringIsParsed(): void
    {
        $this->assertJsonTime(
            1609556645,
            '2021-01-02T03:04:05+00:00',
            DateTimeApiFormatter::toJson('2021-01-02 12:04:05+09'),
        );
    }

    public function testUnparsableStringIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DateTimeApiFormatter::toJson('not a time');
    }

    public function testEmptyStringIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DateTimeApiFormatter::toJson('');
    }

    private function assertJsonTime(int $time, string $iso8601, ?JsonTime $actual): void
    {
        $this->assertInstanceOf(JsonTime::class, $actual);
        $this->assertSame($time, $actual->time());
        $this->assertSame($iso8601, $actual->iso8601());
    }
}
