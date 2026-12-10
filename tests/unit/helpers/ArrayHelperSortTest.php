<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use Yii;
use yii\base\InvalidArgumentException;
use yii\helpers\ArrayHelper;

use function array_values;

use const SORT_FLAG_CASE;
use const SORT_STRING;

final class ArrayHelperSortTest extends Unit
{
    public function testSortUsesTheCallbackAndReturnsAList(): void
    {
        $this->assertSame(
            [3, 2, 1],
            ArrayHelper::sort(['a' => 1, 'b' => 3, 'c' => 2], static fn (int $a, int $b): int => $b <=> $a),
        );
    }

    public function testAsortUsesTheCallbackAndKeepsTheKeys(): void
    {
        $this->assertSame(
            ['b' => 3, 'c' => 2, 'a' => 1],
            ArrayHelper::asort(['a' => 1, 'b' => 3, 'c' => 2], static fn (int $a, int $b): int => $b <=> $a),
        );
    }

    public function testAsortStringsSortsNaturallyByDefault(): void
    {
        $this->assertSame(
            ['y' => 'item2', 'x' => 'item10'],
            ArrayHelper::asortStrings(['x' => 'item10', 'y' => 'item2']),
        );
    }

    public function testAsortStringsUsesTheFlags(): void
    {
        $this->assertSame(
            ['x' => 'item10', 'y' => 'item2'],
            ArrayHelper::asortStrings(['y' => 'item2', 'x' => 'item10'], SORT_STRING),
        );
        $this->assertSame(
            ['y' => 'a', 'x' => 'B'],
            ArrayHelper::asortStrings(['x' => 'B', 'y' => 'a'], SORT_FLAG_CASE | SORT_STRING),
        );
    }

    public function testAsortLocaleSortsInTheOrderOfTheLanguage(): void
    {
        // Hiragana and katakana in the order of the Japanese syllabary, not of the code points
        $this->assertSame(
            ['z' => 'あ', 'y' => 'イ', 'x' => 'う'],
            ArrayHelper::asortLocale(['x' => 'う', 'y' => 'イ', 'z' => 'あ'], 'ja-JP'),
        );
    }

    public function testAsortLocaleDependsOnTheLocale(): void
    {
        $array = ['umlaut' => 'ä', 'z' => 'z', 'a' => 'a'];

        // German sorts "ä" with "a", Swedish after "z"
        $this->assertSame(
            ['a' => 'a', 'umlaut' => 'ä', 'z' => 'z'],
            ArrayHelper::asortLocale($array, 'de-DE'),
        );
        $this->assertSame(
            ['a' => 'a', 'z' => 'z', 'umlaut' => 'ä'],
            ArrayHelper::asortLocale($array, 'sv-SE'),
        );
    }

    public function testAsortLocaleUsesTheLanguageOfTheApplicationByDefault(): void
    {
        $language = Yii::$app->language;
        try {
            Yii::$app->language = 'sv-SE';
            $this->assertSame(
                ['a' => 'a', 'z' => 'z', 'umlaut' => 'ä'],
                ArrayHelper::asortLocale(['umlaut' => 'ä', 'z' => 'z', 'a' => 'a']),
            );
        } finally {
            Yii::$app->language = $language;
        }
    }

    public function testAsortLocaleComparesTheNumbersInTheNamesAsNumbers(): void
    {
        $this->assertSame(
            ['b' => '4Kスコープ', 'a' => '14式竹筒銃・甲'],
            ArrayHelper::asortLocale(['a' => '14式竹筒銃・甲', 'b' => '4Kスコープ'], 'ja-JP'),
        );
        $this->assertSame(
            ['y' => 'item2', 'x' => 'item10'],
            ArrayHelper::asortLocale(['x' => 'item10', 'y' => 'item2'], 'en-US'),
        );
    }

    public function testAsortLocaleDoesNotDependOnTheOrderOfTheInput(): void
    {
        // Collator::SORT_REGULAR compares two numeric strings as numbers and the others by ICU,
        // which made "9" < "10" < "1a" < "9" a cycle
        $expected = ['1a', '9', '10'];
        foreach ([['9', '10', '1a'], ['1a', '10', '9'], ['10', '1a', '9']] as $input) {
            $this->assertSame($expected, array_values(ArrayHelper::asortLocale($input, 'en-US')));
        }
    }

    public function testAsortLocaleOfAnEmptyArray(): void
    {
        $this->assertSame([], ArrayHelper::asortLocale([], 'ja-JP'));
    }

    public function testCompareLocaleComparesInTheOrderOfTheLanguage(): void
    {
        // German sorts "ä" with "a", Swedish after "z"
        $this->assertLessThan(0, ArrayHelper::compareLocale('ä', 'z', 'de-DE'));
        $this->assertGreaterThan(0, ArrayHelper::compareLocale('ä', 'z', 'sv-SE'));
        $this->assertSame(0, ArrayHelper::compareLocale('a', 'a', 'de-DE'));
        $this->assertLessThan(0, ArrayHelper::compareLocale('item2', 'item10', 'en-US'));
    }

    public function testCompareLocaleUsesTheLanguageOfTheApplicationByDefault(): void
    {
        $language = Yii::$app->language;
        try {
            Yii::$app->language = 'sv-SE';
            $this->assertGreaterThan(0, ArrayHelper::compareLocale('ä', 'z'));
        } finally {
            Yii::$app->language = $language;
        }
    }

    public function testAsortStringsRejectsUnsupportedFlags(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ArrayHelper::asortStrings(['a'], 12345);
    }

    public function testAsortStringsRejectsSortLocaleString(): void
    {
        // The value of SORT_LOCALE_STRING, whose constant PHP 8.6 deprecates
        $this->expectException(InvalidArgumentException::class);
        ArrayHelper::asortStrings(['a'], 5);
    }
}
