<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use DateTimeImmutable;
use DateTimeZone;
use app\components\helpers\JsonTime;

use function json_encode;

use const JSON_THROW_ON_ERROR;

final class JsonTimeTest extends Unit
{
    public function testTimeAndIso8601AreTheSameInstant(): void
    {
        $time = new JsonTime(
            new DateTimeImmutable('2021-01-02T12:04:05+09:00'),
            new DateTimeZone('Etc/UTC'),
        );

        $this->assertSame(1609556645, $time->time());
        $this->assertSame('2021-01-02T03:04:05+00:00', $time->iso8601());
    }

    public function testIso8601IsInTheGivenTimezone(): void
    {
        $time = new JsonTime(
            new DateTimeImmutable('2021-01-02T03:04:05+00:00'),
            new DateTimeZone('Asia/Tokyo'),
        );

        $this->assertSame(1609556645, $time->time());
        $this->assertSame('2021-01-02T12:04:05+09:00', $time->iso8601());
    }

    public function testDropsFractionalSeconds(): void
    {
        $time = new JsonTime(
            new DateTimeImmutable('2021-01-02T03:04:05.987+00:00'),
            new DateTimeZone('Etc/UTC'),
        );

        $this->assertSame(1609556645, $time->time());
        $this->assertSame('2021-01-02T03:04:05+00:00', $time->iso8601());
    }

    public function testEncodesAsTimeAndIso8601(): void
    {
        $time = new JsonTime(
            new DateTimeImmutable('2021-01-02T03:04:05+00:00'),
            new DateTimeZone('Etc/UTC'),
        );

        $this->assertSame(
            '{"time":1609556645,"iso8601":"2021-01-02T03:04:05+00:00"}',
            json_encode($time, JSON_THROW_ON_ERROR),
        );
    }
}
