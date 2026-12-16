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
use app\components\gii\model\InjectedTrait;
use app\tests\unit\gii\data\traits\ConstantsTrait;
use app\tests\unit\gii\data\traits\IdentityTrait;
use app\tests\unit\gii\data\traits\NotATrait;
use app\tests\unit\gii\data\traits\NotInjectedTrait;
use app\tests\unit\gii\data\traits\nested\NestedTrait;
use yii\web\IdentityInterface;

use function array_map;

final class InjectedTraitTest extends Unit
{
    public function testFromTraitReadsTheAttributes(): void
    {
        $trait = InjectedTrait::fromTrait(IdentityTrait::class);

        $this->assertNotNull($trait);
        $this->assertSame(IdentityTrait::class, $trait->name);
        $this->assertSame('IdentityTrait', $trait->shortName());
        $this->assertSame(['app\models\Foo', 'app\models\Bar'], $trait->targets);
        $this->assertSame([Stringable::class, IdentityInterface::class], $trait->interfaces);
    }

    public function testFromTraitWithoutImplement(): void
    {
        $trait = InjectedTrait::fromTrait(ConstantsTrait::class);

        $this->assertNotNull($trait);
        $this->assertSame(['app\models\Foo'], $trait->targets);
        $this->assertSame([], $trait->interfaces);
    }

    public function testFromTraitWithoutInjectTo(): void
    {
        $this->assertNull(InjectedTrait::fromTrait(NotInjectedTrait::class));
    }

    public function testFromTraitWithAClass(): void
    {
        $this->assertNull(InjectedTrait::fromTrait(NotATrait::class));
    }

    public function testInjectsInto(): void
    {
        $trait = InjectedTrait::fromTrait(IdentityTrait::class);

        $this->assertNotNull($trait);
        $this->assertTrue($trait->injectsInto('app\models\Foo'));
        $this->assertTrue($trait->injectsInto('app\models\Bar'));
        $this->assertFalse($trait->injectsInto('app\models\Baz'));
        $this->assertFalse($trait->injectsInto('Foo'));
    }

    public function testFindInScansTheDirectoryRecursively(): void
    {
        $traits = InjectedTrait::findIn(__DIR__ . '/data/traits', 'app\tests\unit\gii\data\traits');

        $this->assertSame(
            [ConstantsTrait::class, IdentityTrait::class, NestedTrait::class],
            array_map(static fn (InjectedTrait $trait): string => $trait->name, $traits),
        );
        $this->assertSame([JsonSerializable::class, Stringable::class], $traits[2]->interfaces);
    }

    public function testFindInAMissingDirectory(): void
    {
        $this->assertSame([], InjectedTrait::findIn(__DIR__ . '/data/missing', 'app\tests\unit\gii\data\missing'));
    }
}
