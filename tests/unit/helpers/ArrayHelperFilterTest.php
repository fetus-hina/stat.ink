<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use stdClass;
use yii\helpers\ArrayHelper;

final class ArrayHelperFilterTest extends Unit
{
    public function testWithoutNullsDropsOnlyNullAndKeepsTheKeys(): void
    {
        $object = new stdClass();

        $this->assertSame(
            ['a' => 0, 'c' => '', 'd' => false, 'e' => [], 'f' => '0', 'g' => $object],
            ArrayHelper::withoutNulls([
                'a' => 0,
                'b' => null,
                'c' => '',
                'd' => false,
                'e' => [],
                'f' => '0',
                'g' => $object,
            ]),
        );
    }

    public function testWithoutNullsOfAnEmptyArray(): void
    {
        $this->assertSame([], ArrayHelper::withoutNulls([]));
    }

    public function testWithoutBlanksDropsWhatIsBlankAndKeepsTheKeys(): void
    {
        $this->assertSame(
            [0 => 'a', 3 => '0', 5 => 0, 6 => []],
            ArrayHelper::withoutBlanks(['a', null, '', '0', false, 0, []]),
        );
    }

    public function testWithoutBlanksOfAnEmptyArray(): void
    {
        $this->assertSame([], ArrayHelper::withoutBlanks([]));
    }
}
