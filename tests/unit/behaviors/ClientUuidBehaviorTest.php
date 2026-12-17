<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\behaviors;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\behaviors\ClientUuidBehavior;
use yii\base\DynamicModel;
use yii\base\InvalidConfigException;

final class ClientUuidBehaviorTest extends Unit
{
    private const string NAMESPACE = '15de9082-1c7b-11e7-8f94-001b21a098c2';
    private const string V4_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    /**
     * @return array<string, array{mixed}>
     */
    public static function blankProvider(): array
    {
        return [
            'null' => [null],
            'empty' => [''],
            'spaces' => ['  '],
            'array' => [['a']],
        ];
    }

    #[DataProvider('blankProvider')]
    public function testCreatesARandomUuidForABlankValue(mixed $value): void
    {
        $this->assertMatchesRegularExpression(self::V4_PATTERN, ClientUuidBehavior::createUuid($value, self::NAMESPACE));
    }

    public function testNormalizesAUuid(): void
    {
        $this->assertSame(
            'a0b1c2d3-e4f5-4a6b-8c7d-9e0f1a2b3c4d',
            ClientUuidBehavior::createUuid(' {A0B1C2D3-E4F5-4A6B-8C7D-9E0F1A2B3C4D} ', self::NAMESPACE),
        );
    }

    public function testCreatesANameBasedUuidForOtherValues(): void
    {
        $uuid = ClientUuidBehavior::createUuid('client-id-1', self::NAMESPACE);

        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-5[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid);
        $this->assertSame($uuid, ClientUuidBehavior::createUuid('client-id-1', self::NAMESPACE));
        $this->assertNotSame($uuid, ClientUuidBehavior::createUuid('client-id-2', self::NAMESPACE));
        $this->assertNotSame($uuid, ClientUuidBehavior::createUuid('client-id-1', '6ba7b810-9dad-11d1-80b4-00c04fd430c8'));
    }

    public function testFillsTheAttributeBeforeValidation(): void
    {
        $model = new DynamicModel(['client_uuid' => 'A0B1C2D3-E4F5-4A6B-8C7D-9E0F1A2B3C4D']);
        $model->attachBehavior('uuid', ['class' => ClientUuidBehavior::class, 'namespace' => self::NAMESPACE]);

        $model->validate();

        $this->assertSame('a0b1c2d3-e4f5-4a6b-8c7d-9e0f1a2b3c4d', $model->client_uuid);
    }

    public function testRequiresTheNamespace(): void
    {
        $this->expectException(InvalidConfigException::class);

        new ClientUuidBehavior();
    }
}
