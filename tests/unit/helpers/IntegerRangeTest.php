<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use app\components\helpers\db\IntegerRange;
use yii\validators\NumberValidator;

/**
 * Tests the bounds of IntegerRange as the max of an integer validator
 */
final class IntegerRangeTest extends Unit
{
    public function testIntegerMaxAcceptsTheLargestInteger(): void
    {
        $validator = new NumberValidator(['integerOnly' => true, 'max' => IntegerRange::INTEGER_MAX]);

        $this->assertTrue($validator->validate('2147483647'));
        $this->assertFalse($validator->validate('2147483648'));
    }

    public function testBigintMaxRejectsTheValuesBeyondBigint(): void
    {
        $validator = new NumberValidator(['integerOnly' => true, 'max' => IntegerRange::BIGINT_MAX]);

        $this->assertTrue($validator->validate('9223372036854774783'));
        // 2^63, which the validator compares as a float equal to PHP_INT_MAX
        $this->assertFalse($validator->validate('9223372036854775808'));
        $this->assertFalse($validator->validate('99999999999999999999'));
    }
}
