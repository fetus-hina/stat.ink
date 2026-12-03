<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use yii\base\InvalidArgumentException;
use yii\helpers\ArrayHelper;

use const SORT_FLAG_CASE;
use const SORT_STRING;

class ArrayHelperSortTest extends Unit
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

    public function testAsortStringsRejectsUnsupportedFlags(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ArrayHelper::asortStrings(['a'], 12345);
    }
}
