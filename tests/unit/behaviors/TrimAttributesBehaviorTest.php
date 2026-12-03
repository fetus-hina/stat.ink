<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\behaviors;

use ArrayObject;
use Codeception\Test\Unit;
use app\components\behaviors\TrimAttributesBehavior;
use yii\base\DynamicModel;

final class TrimAttributesBehaviorTest extends Unit
{
    /**
     * @param array<string, mixed> $values
     */
    private function trim(array $values, bool $recursive = true): DynamicModel
    {
        $model = new DynamicModel($values);
        $model->attachBehavior('trim', [
            'class' => TrimAttributesBehavior::class,
            'targets' => ['value'],
            'recursive' => $recursive,
        ]);
        $model->validate();
        return $model;
    }

    public function testTrimsScalars(): void
    {
        $this->assertSame('abc', $this->trim(['value' => " abc\n"])->value);
        $this->assertSame('1', $this->trim(['value' => 1])->value);
        $this->assertNull($this->trim(['value' => '  '])->value);
        $this->assertNull($this->trim(['value' => null])->value);
        $this->assertTrue($this->trim(['value' => true])->value);
    }

    public function testLeavesOtherAttributes(): void
    {
        $this->assertSame(' x ', $this->trim(['value' => 'a', 'other' => ' x '])->other);
    }

    public function testTrimsArraysRecursively(): void
    {
        $this->assertSame(
            ['a' => 'x', 3 => null, 'b' => ['y']],
            $this->trim(['value' => ['a' => ' x ', 3 => ' ', 'b' => [' y']]])->value,
        );
        $this->assertSame(
            [' x '],
            $this->trim(['value' => [' x ']], recursive: false)->value,
        );
    }

    public function testTrimsArrayObjects(): void
    {
        $value = $this->trim(['value' => new ArrayObject(['a' => ' x '])])->value;
        $this->assertInstanceOf(ArrayObject::class, $value);
        $this->assertSame(['a' => 'x'], $value->getArrayCopy());
    }
}
