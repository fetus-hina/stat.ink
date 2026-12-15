<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use DateTimeImmutable;
use DateTimeZone;
use app\components\helpers\JsonTerm;

use function json_encode;

use const JSON_THROW_ON_ERROR;

final class JsonTermTest extends Unit
{
    public function testFromHalfOpenEndsOneSecondBeforeTheEnd(): void
    {
        $term = JsonTerm::fromHalfOpen(
            new DateTimeImmutable('2021-01-02T00:00:00+00:00'),
            new DateTimeImmutable('2021-01-03T00:00:00+00:00'),
        );

        $this->assertSame('2021-01-02T00:00:00+00:00', $term->s->iso8601());
        $this->assertSame('2021-01-02T23:59:59+00:00', $term->e->iso8601());
        $this->assertSame($term->s->time() + 86399, $term->e->time());
    }

    public function testFromHalfOpenAppliesTimezone(): void
    {
        $term = JsonTerm::fromHalfOpen(
            new DateTimeImmutable('2021-01-02T00:00:00+00:00'),
            new DateTimeImmutable('2021-01-03T00:00:00+00:00'),
            new DateTimeZone('Asia/Tokyo'),
        );

        $this->assertSame('2021-01-02T09:00:00+09:00', $term->s->iso8601());
        $this->assertSame('2021-01-03T08:59:59+09:00', $term->e->iso8601());
    }

    public function testEncodesAsStartAndEnd(): void
    {
        $term = JsonTerm::fromHalfOpen(
            new DateTimeImmutable('2021-01-02T00:00:00+00:00'),
            new DateTimeImmutable('2021-01-03T00:00:00+00:00'),
        );

        $this->assertSame(
            '{"s":{"time":1609545600,"iso8601":"2021-01-02T00:00:00+00:00"},'
                . '"e":{"time":1609631999,"iso8601":"2021-01-02T23:59:59+00:00"}}',
            json_encode($term, JSON_THROW_ON_ERROR),
        );
    }
}
