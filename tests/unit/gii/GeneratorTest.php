<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\gii;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use JsonSerializable;
use Stringable;
use app\components\gii\model\Generator;
use app\components\gii\model\InjectedTrait;
use app\tests\unit\gii\data\traits\ConstantsTrait;
use app\tests\unit\gii\data\traits\IdentityTrait;
use app\tests\unit\gii\data\traits\nested\NestedTrait;
use yii\db\ColumnSchema;
use yii\db\Schema;
use yii\db\TableSchema;
use yii\db\pgsql\ColumnSchema as PgsqlColumnSchema;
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

    /**
     * @return array<string, array{list<string>, list<string>, list<string>}>
     */
    public static function nameConflictProvider(): array
    {
        return [
            'no conflict' => [
                ['Override', 'Stringable', 'app\\models\\traits\\FooTrait', 'yii\\db\\ActiveRecord'],
                ['Foo', 'Bar'],
                [],
            ],
            'two imports' => [
                ['app\\interfaces\\IdentityInterface', 'yii\\db\\ActiveRecord', 'yii\\web\\IdentityInterface'],
                ['Foo'],
                ['IdentityInterface'],
            ],
            'an import and a class in the namespace' => [
                ['app\\models\\traits\\Foo', 'yii\\db\\ActiveRecord'],
                ['Foo', 'Bar'],
                ['Foo'],
            ],
            'case-insensitive' => [
                ['app\\models\\traits\\FOO', 'yii\\db\\ActiveRecord'],
                ['Foo'],
                ['FOO'],
            ],
        ];
    }

    /**
     * @param list<string> $imports
     * @param list<string> $localNames
     * @param list<string> $expected
     */
    #[DataProvider('nameConflictProvider')]
    public function testFindNameConflicts(array $imports, array $localNames, array $expected): void
    {
        $this->assertSame($expected, Generator::findNameConflicts($imports, $localNames));
    }

    public function testTheTraitsOfAnotherNamespace(): void
    {
        $generator = $this->createGenerator();
        $generator->ns = 'app\models\other';

        $this->assertSame([], $generator->getInjectedTraits('Foo'));
    }

    public function testArrayColumnsAreSafe(): void
    {
        $table = new TableSchema();
        $table->name = 'gii_test_array_columns';
        foreach (
            [
                ['tags', Schema::TYPE_TEXT, 1, false],
                ['scores', Schema::TYPE_INTEGER, 1, true],
                ['name', Schema::TYPE_TEXT, 0, false],
            ] as [$name, $type, $dimension, $allowNull]
        ) {
            $column = new PgsqlColumnSchema();
            $column->name = $name;
            $column->type = $type;
            $column->dimension = $dimension;
            $column->allowNull = $allowNull;
            $table->columns[$name] = $column;
        }

        $rules = $this->createGenerator()->generateRules($table);

        // The arrays are read as ArrayExpression, which the string and integer validators reject
        $this->assertContains("[['tags', 'scores'], 'safe']", $rules);
        $this->assertContains("[['name'], 'string']", $rules);
        $this->assertNotContains("[['scores'], 'integer']", $rules);
        $this->assertSame('text', $table->columns['tags']->type, 'The table schema is left as it is');
    }

    public function testIsArrayColumn(): void
    {
        $array = new PgsqlColumnSchema();
        $array->dimension = 1;

        $this->assertTrue(Generator::isArrayColumn($array));
        $this->assertFalse(Generator::isArrayColumn(new PgsqlColumnSchema()));
        $this->assertFalse(Generator::isArrayColumn(new ColumnSchema()));
    }
}
