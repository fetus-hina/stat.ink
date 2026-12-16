<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\gii;

use Codeception\Test\Unit;
use JsonSerializable;
use Stringable;
use app\components\gii\model\Generator;
use app\components\gii\model\InjectedTrait;
use app\tests\unit\gii\data\traits\ConstantsTrait;
use app\tests\unit\gii\data\traits\IdentityTrait;
use app\tests\unit\gii\data\traits\nested\NestedTrait;
use yii\web\IdentityInterface;

use function array_map;

final class GeneratorTest extends Unit
{
    private function createGenerator(): Generator
    {
        return new Generator([
            'ns' => 'app\models',
            'traitNamespace' => 'app\tests\unit\gii\data\traits',
        ]);
    }

    public function testGetInjectedTraits(): void
    {
        $generator = $this->createGenerator();
        $names = static fn (array $traits): array => array_map(
            static fn (InjectedTrait $trait): string => $trait->name,
            $traits,
        );

        $this->assertSame(
            [ConstantsTrait::class, IdentityTrait::class],
            $names($generator->getInjectedTraits('Foo')),
        );
        $this->assertSame(
            [IdentityTrait::class, NestedTrait::class],
            $names($generator->getInjectedTraits('Bar')),
        );
        $this->assertSame([], $generator->getInjectedTraits('Baz'));
    }

    public function testGetImplementedInterfaces(): void
    {
        $generator = $this->createGenerator();

        $this->assertSame(
            [IdentityInterface::class, Stringable::class],
            $generator->getImplementedInterfaces('Foo'),
        );
        // Sorted by the short names, as the class declaration lists them. Stringable comes from two traits
        $this->assertSame(
            [IdentityInterface::class, JsonSerializable::class, Stringable::class],
            $generator->getImplementedInterfaces('Bar'),
        );
        $this->assertSame([], $generator->getImplementedInterfaces('Baz'));
    }

    public function testTheTraitsOfAnotherNamespace(): void
    {
        $generator = $this->createGenerator();
        $generator->ns = 'app\models\other';

        $this->assertSame([], $generator->getInjectedTraits('Foo'));
    }
}
