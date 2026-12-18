<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\behaviors;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\behaviors\JsonObjectBehavior;
use stdClass;
use yii\base\DynamicModel;

final class JsonObjectBehaviorTest extends Unit
{
    /**
     * @return array<string, array{mixed, array<string, mixed>|null}>
     */
    public static function valueProvider(): array
    {
        return [
            'an object' => [(object)['a' => 1], ['a' => 1]],
            'an associative array' => [['a' => 1], ['a' => 1]],
            'a JSON object' => ['{"a":1,"b":{"c":2}}', ['a' => 1, 'b' => (object)['c' => 2]]],
            'a list' => [[1, 2], null],
            'a JSON array' => ['[1,2]', null],
            'a JSON number' => ['123', null],
            'a broken JSON' => ['{"a":', null],
            'null' => [null, null],
            'a number' => [123, null],
        ];
    }

    /**
     * @param array<string, mixed>|null $expected
     */
    #[DataProvider('valueProvider')]
    public function testToObject(mixed $value, ?array $expected): void
    {
        $object = JsonObjectBehavior::toObject($value);

        if ($expected === null) {
            $this->assertNull($object);
        } else {
            $this->assertInstanceOf(stdClass::class, $object);
            $this->assertEquals((object)$expected, $object);
        }
    }

    public function testConvertsTheAttributesAfterValidation(): void
    {
        $model = new DynamicModel(['json' => '{"a":1}', 'other' => '{"b":2}']);
        $model->attachBehavior('json', ['class' => JsonObjectBehavior::class, 'attributes' => ['json']]);

        $this->assertTrue($model->validate());
        $this->assertEquals((object)['a' => 1], $model->json);
        $this->assertSame('{"b":2}', $model->other);
    }

    public function testKeepsTheAttributesOfAnInvalidModel(): void
    {
        $model = new DynamicModel(['json' => '{"a":1}']);
        $model->addRule(['json'], 'integer');
        $model->attachBehavior('json', ['class' => JsonObjectBehavior::class, 'attributes' => ['json']]);

        $this->assertFalse($model->validate());
        $this->assertSame('{"a":1}', $model->json);
    }
}
