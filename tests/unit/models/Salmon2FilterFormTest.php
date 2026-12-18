<?php

declare(strict_types=1);

namespace tests\models;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use DateTimeImmutable;
use app\models\Salmon2FilterForm;

final class Salmon2FilterFormTest extends Unit
{
    #[DataProvider('provideMonths')]
    public function testIsSelectableMonth(string $monthStart, string $now, bool $expected): void
    {
        $this->assertSame(
            $expected,
            Salmon2FilterForm::isSelectableMonth(
                new DateTimeImmutable($monthStart),
                new DateTimeImmutable($now),
            ),
        );
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function provideMonths(): array
    {
        return [
            'before the first month' => ['2017-12-01T00:00:00+00:00', '2020-06-15T00:00:00+00:00', false],
            'the first month' => ['2018-01-01T00:00:00+00:00', '2020-06-15T00:00:00+00:00', true],
            'the current month' => ['2020-06-01T00:00:00+00:00', '2020-06-15T00:00:00+00:00', true],
            'the next month' => ['2020-07-01T00:00:00+00:00', '2020-06-15T00:00:00+00:00', false],
            'the last second of the month' => ['2020-07-01T00:00:00+00:00', '2020-06-30T23:59:59+00:00', false],
            'the first second of the month' => ['2020-07-01T00:00:00+00:00', '2020-07-01T00:00:00+00:00', true],
            'now in another time zone' => ['2020-07-01T00:00:00+00:00', '2020-07-01T08:00:00+09:00', false],
        ];
    }

    #[DataProvider('provideTerms')]
    public function testValidatesTerm(string $term, bool $expected): void
    {
        $form = new Salmon2FilterForm();
        $form->term = $term;

        $this->assertSame($expected, $form->validate(['term']));
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function provideTerms(): array
    {
        return [
            'year and month' => ['2018-07', true],
            'this rotation' => ['this-rotation', true],
            'year and month with a newline' => ["2018-07\n", false],
            'this rotation with a newline' => ["this-rotation\n", false],
            'unknown' => ['bogus', false],
        ];
    }
}
