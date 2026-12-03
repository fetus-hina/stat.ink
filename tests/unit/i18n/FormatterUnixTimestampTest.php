<?php

declare(strict_types=1);

namespace tests\i18n;

use Codeception\Test\Unit;
use DateTimeImmutable;
use InvalidArgumentException;
use app\components\i18n\Formatter;

final class FormatterUnixTimestampTest extends Unit
{
    private function createFormatter(): Formatter
    {
        return new Formatter([
            'locale' => 'en-US',
            'timeZone' => 'Asia/Tokyo',
        ]);
    }

    public function testIntegerIsReturnedAsIs(): void
    {
        $this->assertSame(1609556645, $this->createFormatter()->toUnixTimestamp(1609556645));
    }

    public function testFloatDropsFractionalPart(): void
    {
        $this->assertSame(1609556645, $this->createFormatter()->toUnixTimestamp(1609556645.9));
    }

    public function testDateTimeStringIsParsed(): void
    {
        $this->assertSame(
            1609556645,
            $this->createFormatter()->toUnixTimestamp('2021-01-02T03:04:05+00:00'),
        );
    }

    public function testDateTimeObjectIsConverted(): void
    {
        $this->assertSame(
            1609556645,
            $this->createFormatter()->toUnixTimestamp(new DateTimeImmutable('@1609556645')),
        );
    }

    public function testUnsupportedTypeThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->createFormatter()->toUnixTimestamp(['2021-01-02']);
    }
}
