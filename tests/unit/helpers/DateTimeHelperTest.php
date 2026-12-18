<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Override;
use UnhandledMatchError;
use ValueError;
use Yii;
use app\components\helpers\DateTimeHelper;

use function array_map;
use function date_default_timezone_get;
use function date_default_timezone_set;
use function microtime;
use function time;

final class DateTimeHelperTest extends Unit
{
    /**
     * @var array<string, mixed>
     */
    private array $server;

    #[Override]
    protected function _before(): void
    {
        $this->server = $_SERVER;
    }

    #[Override]
    protected function _after(): void
    {
        $_SERVER = $this->server;
    }

    public function testRequestTime(): void
    {
        $_SERVER['REQUEST_TIME'] = 1700000000;
        $this->assertSame(1700000000, DateTimeHelper::requestTime());
    }

    public function testRequestTimeFromNumericString(): void
    {
        $_SERVER['REQUEST_TIME'] = '1700000000';
        $this->assertSame(1700000000, DateTimeHelper::requestTime());
    }

    public function testRequestTimeFallsBackToCurrentTime(): void
    {
        foreach ([null, 'invalid'] as $value) {
            if ($value === null) {
                unset($_SERVER['REQUEST_TIME']);
            } else {
                $_SERVER['REQUEST_TIME'] = $value;
            }

            $before = time();
            $actual = DateTimeHelper::requestTime();
            $this->assertGreaterThanOrEqual($before, $actual);
            $this->assertLessThanOrEqual(time(), $actual);
        }
    }

    public function testRequestTimeFloat(): void
    {
        $_SERVER['REQUEST_TIME_FLOAT'] = 1700000000.25;
        $this->assertSame(1700000000.25, DateTimeHelper::requestTimeFloat());

        $_SERVER['REQUEST_TIME_FLOAT'] = 1700000000;
        $this->assertSame(1700000000.0, DateTimeHelper::requestTimeFloat());
    }

    public function testRequestTimeFloatFallsBackToCurrentTime(): void
    {
        unset($_SERVER['REQUEST_TIME_FLOAT']);
        $before = microtime(true);
        $actual = DateTimeHelper::requestTimeFloat();
        $this->assertGreaterThanOrEqual($before, $actual);
        $this->assertLessThanOrEqual(microtime(true), $actual);
    }

    public function testNowUsesRequestTime(): void
    {
        $_SERVER['REQUEST_TIME'] = 1700000000;
        $this->assertSame(1700000000, DateTimeHelper::now()->getTimestamp());
    }

    public function testParse(): void
    {
        $actual = DateTimeHelper::parse('2023-12-01T09:00:00+09:00');
        $this->assertNotNull($actual);
        $this->assertSame(1701388800, $actual->getTimestamp());

        // The format of PostgreSQL timestamptz
        $this->assertSame(
            1701388800,
            DateTimeHelper::parse('2023-12-01 09:00:00.123+09')?->getTimestamp(),
        );
    }

    public function testParseInDefaultTimeZone(): void
    {
        // A string without an offset is in the default time zone, as strtotime() does
        $timeZone = date_default_timezone_get();
        try {
            date_default_timezone_set('Etc/UTC');
            $this->assertSame(1701421200, DateTimeHelper::parse('2023-12-01 09:00:00')?->getTimestamp());

            date_default_timezone_set('Asia/Tokyo');
            $this->assertSame(1701388800, DateTimeHelper::parse('2023-12-01 09:00:00')?->getTimestamp());
        } finally {
            date_default_timezone_set($timeZone);
        }
    }

    public function testParseInTimeZone(): void
    {
        // A string without an offset is in the given time zone
        $utc = new DateTimeZone('Etc/UTC');
        $this->assertSame(1701421200, DateTimeHelper::parse('2023-12-01 09:00:00', $utc)?->getTimestamp());

        // An offset in the string wins over the given time zone
        $this->assertSame(1701388800, DateTimeHelper::parse('2023-12-01T09:00:00+09:00', $utc)?->getTimestamp());
    }

    public function testParseInvalid(): void
    {
        $this->assertNull(DateTimeHelper::parse(null));
        $this->assertNull(DateTimeHelper::parse('bogus'));

        // new DateTimeImmutable('') would be the current time
        $this->assertNull(DateTimeHelper::parse(''));
        $this->assertNull(DateTimeHelper::parse(' '));
    }

    public function testStartOfDay(): void
    {
        $date = DateTimeHelper::startOfDay('2024-03-01', new DateTimeZone('Asia/Tokyo'));
        $this->assertSame('2024-03-01T00:00:00+09:00', $date->format(DateTimeInterface::ATOM));
        $this->assertSame('Asia/Tokyo', $date->getTimezone()->getName());
    }

    public function testStartOfDayWhenMidnightIsSkipped(): void
    {
        // In Santiago, clocks went forward at 00:00 on 2024-09-08: the day starts at 01:00
        $date = DateTimeHelper::startOfDay('2024-09-08', new DateTimeZone('America/Santiago'));
        $this->assertSame('2024-09-08T01:00:00-03:00', $date->format(DateTimeInterface::ATOM));
    }

    public function testStartOfDayRejectsOtherFormats(): void
    {
        $tz = new DateTimeZone('Asia/Tokyo');
        foreach (['2024-02-30', '2024-3-1', '2024-03-01 00:00:00', ''] as $value) {
            try {
                DateTimeHelper::startOfDay($value, $tz);
                $this->fail("Accepted {$value}");
            } catch (ValueError) {
            }
        }
    }

    public function testFormatMinutesSeconds(): void
    {
        $this->assertSame('0:00', DateTimeHelper::formatMinutesSeconds(0));
        $this->assertSame('0:09', DateTimeHelper::formatMinutesSeconds(9));
        $this->assertSame('1:00', DateTimeHelper::formatMinutesSeconds(60));
        $this->assertSame('4:59', DateTimeHelper::formatMinutesSeconds(299));
        $this->assertSame('125:05', DateTimeHelper::formatMinutesSeconds(7505));
        $this->assertSame('-0:05', DateTimeHelper::formatMinutesSeconds(-5));
        $this->assertSame('-1:05', DateTimeHelper::formatMinutesSeconds(-65));
    }

    public function testElapsedSeconds(): void
    {
        $this->assertSame(
            90,
            DateTimeHelper::elapsedSeconds('2023-12-01 09:00:00+09', '2023-12-01 09:01:30+09'),
        );
        $this->assertSame(
            90,
            DateTimeHelper::elapsedSeconds('2023-12-01 09:00:00+09', '2023-12-01T00:01:30+00:00'),
        );
        $this->assertSame(0, DateTimeHelper::elapsedSeconds('2023-12-01 09:00:00+09', '2023-12-01 09:00:00+09'));
        $this->assertSame(
            -90,
            DateTimeHelper::elapsedSeconds('2023-12-01 09:01:30+09', '2023-12-01 09:00:00+09'),
        );
    }

    public function testElapsedSecondsInvalid(): void
    {
        $this->assertNull(DateTimeHelper::elapsedSeconds(null, '2023-12-01 09:00:00+09'));
        $this->assertNull(DateTimeHelper::elapsedSeconds('2023-12-01 09:00:00+09', null));
        $this->assertNull(DateTimeHelper::elapsedSeconds('bogus', '2023-12-01 09:00:00+09'));
        $this->assertNull(DateTimeHelper::elapsedSeconds('2023-12-01 09:00:00+09', ''));
    }

    public function testFromTimestamp(): void
    {
        $tz = Yii::$app->timeZone;
        try {
            Yii::$app->timeZone = 'Asia/Tokyo';
            $value = DateTimeHelper::fromTimestamp(1701388800);
            $this->assertSame(1701388800, $value->getTimestamp());
            $this->assertSame('2023-12-01T09:00:00+09:00', $value->format(DateTimeInterface::ATOM));

            Yii::$app->timeZone = 'Etc/UTC';
            $this->assertSame(
                '2023-12-01T00:00:00+00:00',
                DateTimeHelper::fromTimestamp(1701388800)->format(DateTimeInterface::ATOM),
            );
        } finally {
            Yii::$app->timeZone = $tz;
        }
    }

    public function testIsoWeekStart(): void
    {
        $tz = Yii::$app->timeZone;
        try {
            Yii::$app->timeZone = 'Asia/Tokyo';
            $this->assertSame(
                '2023-12-04T00:00:00+09:00',
                DateTimeHelper::isoWeekStart(2023, 49)->format(DateTimeInterface::ATOM),
            );

            // The first week of an ISO year can start in the previous calendar year
            $this->assertSame('2024-12-30', DateTimeHelper::isoWeekStart(2025, 1)->format('Y-m-d'));
            $this->assertSame('2020-12-28', DateTimeHelper::isoWeekStart(2020, 53)->format('Y-m-d'));
            $this->assertSame('2021-01-04', DateTimeHelper::isoWeekStart(2021, 1)->format('Y-m-d'));

            Yii::$app->timeZone = 'Etc/UTC';
            $this->assertSame(
                '2023-12-04T00:00:00+00:00',
                DateTimeHelper::isoWeekStart(2023, 49)->format(DateTimeInterface::ATOM),
            );
        } finally {
            Yii::$app->timeZone = $tz;
        }
    }

    public function testDateRange(): void
    {
        $this->assertSame(
            ['2024-02-27', '2024-02-28', '2024-02-29', '2024-03-01'],
            DateTimeHelper::dateRange('2024-02-27', '2024-03-01'),
        );
        $this->assertSame(['2023-12-31', '2024-01-01'], DateTimeHelper::dateRange('2023-12-31', '2024-01-01'));
        $this->assertSame(['2024-03-01'], DateTimeHelper::dateRange('2024-03-01', '2024-03-01'));
        $this->assertSame([], DateTimeHelper::dateRange('2024-03-02', '2024-03-01'));
    }

    public function testUtcMonthStart(): void
    {
        // 2024-03-01T05:00:00+09:00 is still February in UTC
        $time = new DateTimeImmutable('2024-03-01T05:00:00+09:00');
        $this->assertSame(
            '2024-02-01T00:00:00+00:00',
            DateTimeHelper::utcMonthStart($time)->format(DateTimeInterface::ATOM),
        );
        $this->assertSame(
            '2024-01-01T00:00:00+00:00',
            DateTimeHelper::utcMonthStart($time, -1)->format(DateTimeInterface::ATOM),
        );
        $this->assertSame(
            '2024-03-01T00:00:00+00:00',
            DateTimeHelper::utcMonthStart($time, 1)->format(DateTimeInterface::ATOM),
        );

        // Across a year
        $this->assertSame(
            '2023-12-01T00:00:00+00:00',
            DateTimeHelper::utcMonthStart(new DateTimeImmutable('2024-01-31T23:59:59+00:00'), -1)
                ->format(DateTimeInterface::ATOM),
        );
    }

    public function testTermRange(): void
    {
        $now = new DateTimeImmutable('2024-03-01T09:30:15+09:00');
        $range = static fn (string $term): array => array_map(
            static fn (DateTimeImmutable $t): string => $t->format(DateTimeInterface::ATOM),
            DateTimeHelper::termRange($term, $now),
        );

        $this->assertSame(['2024-02-29T09:30:15+09:00', '2024-03-01T09:30:15+09:00'], $range('24h'));
        $this->assertSame(['2024-03-01T00:00:00+09:00', '2024-03-02T00:00:00+09:00'], $range('today'));
        $this->assertSame(['2024-02-29T00:00:00+09:00', '2024-03-01T00:00:00+09:00'], $range('yesterday'));
    }

    public function testTermRangeWhenMidnightIsSkipped(): void
    {
        // In Santiago, clocks went forward at 00:00 on 2024-09-08: the day starts at 01:00
        $tz = new DateTimeZone('America/Santiago');

        [$from, $to] = DateTimeHelper::termRange('today', new DateTimeImmutable('2024-09-08T12:00:00', $tz));
        $this->assertSame('2024-09-08T01:00:00-03:00', $from->format(DateTimeInterface::ATOM));
        $this->assertSame('2024-09-09T00:00:00-03:00', $to->format(DateTimeInterface::ATOM));

        [$from, $to] = DateTimeHelper::termRange('yesterday', new DateTimeImmutable('2024-09-08T12:00:00', $tz));
        $this->assertSame('2024-09-07T00:00:00-04:00', $from->format(DateTimeInterface::ATOM));
        $this->assertSame('2024-09-08T01:00:00-03:00', $to->format(DateTimeInterface::ATOM));

        [$from, $to] = DateTimeHelper::termRange('today', new DateTimeImmutable('2024-09-07T12:00:00', $tz));
        $this->assertSame('2024-09-07T00:00:00-04:00', $from->format(DateTimeInterface::ATOM));
        $this->assertSame('2024-09-08T01:00:00-03:00', $to->format(DateTimeInterface::ATOM));

        [$from] = DateTimeHelper::termRange('yesterday', new DateTimeImmutable('2024-09-09T00:30:00', $tz));
        $this->assertSame('2024-09-08T01:00:00-03:00', $from->format(DateTimeInterface::ATOM));
    }

    public function testTermRangeUnknown(): void
    {
        $this->expectException(UnhandledMatchError::class);
        DateTimeHelper::termRange('this-period', new DateTimeImmutable());
    }

    public function testTermRangeAcrossDaylightSavingTime(): void
    {
        // Clocks went forward at 02:00 on 2024-03-10 in New York: the day is 23 hours long,
        // while "24 hours" is still 24 hours
        $now = new DateTimeImmutable('2024-03-11T12:00:00', new DateTimeZone('America/New_York'));

        [$from, $to] = DateTimeHelper::termRange('yesterday', $now);
        $this->assertSame('2024-03-10T00:00:00-05:00', $from->format(DateTimeInterface::ATOM));
        $this->assertSame('2024-03-11T00:00:00-04:00', $to->format(DateTimeInterface::ATOM));

        // 12:00 on the day of the change is 23 hours after midnight, so 24 hours earlier is 11:00 the day before
        $now = new DateTimeImmutable('2024-03-10T12:00:00', new DateTimeZone('America/New_York'));
        [$from] = DateTimeHelper::termRange('24h', $now);
        $this->assertSame('2024-03-09T11:00:00-05:00', $from->format(DateTimeInterface::ATOM));
    }
}
