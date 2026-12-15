<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use DateTimeImmutable;
use DateTimeZone;
use app\components\helpers\DateTimeFormatter;

final class DateTimeFormatterTest extends Unit
{
    public function testIntegerUnixtimeUsesSecondPrecisionUtc(): void
    {
        // 2021-01-02T03:04:05Z
        $this->assertSame(
            '2021-01-02T03:04:05+00:00',
            DateTimeFormatter::unixTimeToString(1609556645),
        );
    }

    public function testFloatUnixtimeIncludesMicroseconds(): void
    {
        $result = DateTimeFormatter::unixTimeToString(1609556645.123456);
        $this->assertSame('2021-01-02T03:04:05.123456+00:00', $result);
    }

    public function testTimezoneOverrideIsApplied(): void
    {
        $tokyo = new DateTimeZone('Asia/Tokyo');
        $this->assertSame(
            '2021-01-02T12:04:05+09:00',
            DateTimeFormatter::unixTimeToString(1609556645, $tokyo),
        );
    }

    public function testUnixTimeToJsonTime(): void
    {
        $this->assertSame(
            [
                'time' => 1609556645,
                'iso8601' => '2021-01-02T03:04:05+00:00',
            ],
            DateTimeFormatter::unixTimeToJsonTime(1609556645)->jsonSerialize(),
        );
        $this->assertSame(
            [
                'time' => 1609556645,
                'iso8601' => '2021-01-02T12:04:05+09:00',
            ],
            DateTimeFormatter::unixTimeToJsonTime(1609556645, new DateTimeZone('Asia/Tokyo'))->jsonSerialize(),
        );
    }

    public function testDateTimeToJsonTimeDropsFractionalSeconds(): void
    {
        $time = new DateTimeImmutable('2021-01-02T12:04:05.5+09:00');
        $this->assertSame(
            [
                'time' => 1609556645,
                'iso8601' => '2021-01-02T03:04:05+00:00',
            ],
            DateTimeFormatter::dateTimeToJsonTime($time)->jsonSerialize(),
        );
        $this->assertSame(
            [
                'time' => 1609556645,
                'iso8601' => '2021-01-02T12:04:05+09:00',
            ],
            DateTimeFormatter::dateTimeToJsonTime($time, new DateTimeZone('Asia/Tokyo'))->jsonSerialize(),
        );
    }

    public function testDateTimeToJsonTimeKeepsNull(): void
    {
        $this->assertNull(DateTimeFormatter::dateTimeToJsonTime(null));
    }
}
