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
use Yii;
use app\attributes\Behavior;
use app\components\gii\model\ExternalMethods;
use app\components\gii\model\Generator;
use app\components\gii\model\InjectedTrait;
use app\components\helpers\TypeHelper;
use app\tests\unit\gii\data\behaviors\FillsSecretBehavior;
use app\tests\unit\gii\data\query\QuuxQuery;
use app\tests\unit\gii\data\traits\BrokenRulesTrait;
use app\tests\unit\gii\data\traits\ConstantsTrait;
use app\tests\unit\gii\data\traits\FindAndQueryTrait;
use app\tests\unit\gii\data\traits\IdentityTrait;
use app\tests\unit\gii\data\traits\ReplacedRulesTrait;
use app\tests\unit\gii\data\traits\SecondReplacedRulesTrait;
use app\tests\unit\gii\data\traits\StaticRulesTrait;
use app\tests\unit\gii\data\traits\nested\NestedTrait;
use stdClass;
use yii\base\InvalidConfigException;
use yii\behaviors\AttributeBehavior;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ColumnSchema;
use yii\db\Connection;
use yii\db\Schema;
use yii\db\TableSchema;
use yii\db\pgsql\ColumnSchema as PgsqlColumnSchema;
use yii\web\IdentityInterface;

use function array_filter;
use function array_map;
use function implode;
use function str_contains;
use function str_ends_with;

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

    public function testEnumColumnsAreInTheirValues(): void
    {
        $table = new TableSchema();
        $table->name = 'gii_test_enum_columns';
        foreach (
            [
                ['mode', ['no', 'not-friend', "it's"]],
                ['name', null],
            ] as [$name, $values]
        ) {
            $column = new PgsqlColumnSchema();
            $column->name = $name;
            $column->type = Schema::TYPE_STRING;
            $column->dbType = $values === null ? 'text' : 'blackout_mode';
            $column->enumValues = $values;
            $column->allowNull = false;
            $table->columns[$name] = $column;
        }

        $rules = $this->createGenerator()->generateRules($table);

        // The template does not generate the opts*() methods that the base generator refers to
        $this->assertContains("[['mode'], 'in', 'range' => ['no', 'not-friend', 'it\\'s']]", $rules);
        $this->assertSame([], array_filter($rules, static fn (string $rule): bool => str_contains($rule, 'opts')));
        $this->assertSame(['no', 'not-friend', "it's"], $table->columns['mode']->enumValues, 'The table schema is left as it is');
    }

    public function testIsArrayColumn(): void
    {
        $array = new PgsqlColumnSchema();
        $array->dimension = 1;

        $this->assertTrue(Generator::isArrayColumn($array));
        $this->assertFalse(Generator::isArrayColumn(new PgsqlColumnSchema()));
        $this->assertFalse(Generator::isArrayColumn(new ColumnSchema()));
    }

    public function testGetBehaviorsInTheOrderOfTheTraits(): void
    {
        $this->assertSame(
            [TimestampBehavior::class, FillsSecretBehavior::class, AttributeBehavior::class],
            array_map(
                static fn (Behavior $behavior): string => $behavior->class,
                $this->createGenerator()->getModelBehaviors('Qux'),
            ),
        );
        $this->assertSame([], $this->createGenerator()->getModelBehaviors('Baz'));
    }

    public function testGetBehaviorsRejectsAClassThatIsNotABehavior(): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage(stdClass::class);

        $this->createGenerator()->getModelBehaviors('Broken');
    }

    public function testGenerateBehaviors(): void
    {
        $this->assertSame(
            [
                'TimestampBehavior::class',
                'FillsSecretBehavior::class',
                implode("\n", [
                    '[',
                    "                'class' => AttributeBehavior::class,",
                    "                'attributes' => [",
                    "                    'beforeInsert' => ['token'],",
                    "                    'beforeValidate' => 'name',",
                    '                ],',
                    "                'value' => 'abc',",
                    '            ]',
                ]),
            ],
            $this->createGenerator()->generateModelBehaviors('Qux'),
        );
        $this->assertSame([], $this->createGenerator()->generateModelBehaviors('Baz'));
    }

    public function testColumnsFilledAfterTheValidationAreNotRequired(): void
    {
        $rules = $this->createGenerator()->generateRules(
            $this->createTable('qux', ['name', 'token', 'secret', 'created_at', 'updated_at']),
        );

        // created_at and updated_at are read from TimestampBehavior, token from the configuration of
        // AttributeBehavior, and secret from the fills of a behavior whose columns cannot be read. name is filled
        // before the validation, which checks it
        $this->assertContains("[['name'], 'required']", $rules);
        $this->assertContains("[['created_at', 'updated_at'], 'safe']", $rules);
        $this->assertContains("[['name', 'token', 'secret'], 'string']", $rules);
        // The columns are not nullable, so they do not get the default value null either
        $this->assertSame([], array_filter($rules, static fn (string $rule): bool => str_contains($rule, "'default'")));
    }

    public function testColumnsOfAnotherModelAreRequired(): void
    {
        $rules = $this->createGenerator()->generateRules(
            $this->createTable('baz', ['name', 'token', 'created_at', 'updated_at']),
        );

        $this->assertContains("[['name', 'token', 'created_at', 'updated_at'], 'required']", $rules);
    }

    /**
     * @return array<string, array{list<string>, string}>
     */
    public static function missingColumnProvider(): array
    {
        return [
            'read from TimestampBehavior' => [['name', 'token', 'secret', 'created_at'], 'updated_at'],
            'read from the configuration' => [['name', 'secret', 'created_at', 'updated_at'], 'token'],
            'filled before the validation' => [['token', 'secret', 'created_at', 'updated_at'], 'name'],
            'given by fills' => [['name', 'token', 'created_at', 'updated_at'], 'secret'],
        ];
    }

    /**
     * @param list<string> $columns
     */
    #[DataProvider('missingColumnProvider')]
    public function testFilledColumnsMustExist(array $columns, string $missing): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage("column {$missing},");

        $this->createGenerator()->generateRules($this->createTable('qux', $columns));
    }

    public function testFillsOfAnAttributeBehaviorIsRejected(): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage(TimestampBehavior::class);

        $this->createGenerator()->generateRules($this->createTable('contradiction', ['created_at', 'updated_at']));
    }

    public function testTheDefaultsOfTimestampsAreInTheTimeZoneOfTheApp(): void
    {
        // PostgreSQL writes the default of a timestamptz column in the time zone of the session
        $db = TypeHelper::instanceOf(Yii::$app->db, Connection::class);
        $db->createCommand('SET TIME ZONE ' . $db->quoteValue('Etc/UTC'))->execute();
        $db->getSchema()->refresh();
        try {
            $generator = new Generator([
                'ns' => 'app\models',
                'tableName' => 'weapon3',
                'modelClass' => 'Weapon3',
                'useClassConstant' => true,
                'templates' => ['default' => '@app/views/gii/model'],
            ]);
            $files = $generator->generate();

            $this->assertStringContainsString(
                "[['release_at'], 'default', 'value' => '2022-01-01 09:00:00+09']",
                $files[0]->content,
            );
        } finally {
            $db->createCommand('SET TIME ZONE ' . $db->quoteValue(Yii::$app->timeZone))->execute();
            $db->getSchema()->refresh();
        }
    }

    public function testIsExtendable(): void
    {
        $this->assertTrue($this->createGenerator()->isExtendable('Extendable'));
        $this->assertFalse($this->createGenerator()->isExtendable('Foo'));
        $this->assertFalse($this->createGenerator()->isExtendable('Baz'));
    }

    public function testGetCustomQuery(): void
    {
        $this->assertSame(QuuxQuery::class, $this->createGenerator()->getCustomQuery('Quux'));
        $this->assertNull($this->createGenerator()->getCustomQuery('Baz'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidCustomQueryProvider(): array
    {
        return [
            'two queries' => ['TwoQueries', ActiveQuery::class],
            'not a query' => ['NotAQuery', stdClass::class],
            // The find() of the model would hide that of the trait
            'a trait declares find()' => ['FindAndQuery', FindAndQueryTrait::class],
        ];
    }

    #[DataProvider('invalidCustomQueryProvider')]
    public function testGetCustomQueryRejects(string $className, string $message): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage($message);

        $this->createGenerator()->getCustomQuery($className);
    }

    public function testGetExternalRules(): void
    {
        $generator = $this->createGenerator();

        // The methods of a mode come in the order of the traits (MoreRulesTrait, RulesTrait) and of the attributes
        $this->assertEquals(
            new ExternalMethods(['trimRules'], ['moreRules', 'emailRules']),
            $generator->getExternalRules('Rules'),
        );
        $this->assertEquals(new ExternalMethods(replace: 'allRules'), $generator->getExternalRules('ReplacedRules'));
        $this->assertEquals(new ExternalMethods(), $generator->getExternalRules('Baz'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidExternalRulesProvider(): array
    {
        return [
            'two replaces' => ['TwoReplaces', SecondReplacedRulesTrait::class],
            'replace and append' => ['ReplaceAndAppend', ReplacedRulesTrait::class],
            'a missing method' => ['MissingRules', 'missingRules'],
            // A static method cannot refer to $this
            'a static method' => ['StaticRules', StaticRulesTrait::class],
            // The method of the model would be called, which is rules() itself
            'a method of the model' => ['OwnMethod', 'rules()'],
        ];
    }

    #[DataProvider('invalidExternalRulesProvider')]
    public function testGetExternalRulesRejects(string $className, string $message): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage($message);

        $this->createGenerator()->getExternalRules($className);
    }

    public function testGetExternalLabels(): void
    {
        $generator = $this->createGenerator();

        // The labels are merged after the generated labels, so a later method overwrites them
        $this->assertEquals(
            new ExternalMethods(after: ['moreLabels', 'translatedLabels']),
            $generator->getExternalLabels('Rules'),
        );
        $this->assertEquals(new ExternalMethods(replace: 'allLabels'), $generator->getExternalLabels('ReplacedRules'));
        $this->assertEquals(new ExternalMethods(), $generator->getExternalLabels('Baz'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidExternalLabelsProvider(): array
    {
        return [
            'two replaces' => ['TwoReplaces', SecondReplacedRulesTrait::class],
            'replace and merge' => ['ReplaceAndMerge', ReplacedRulesTrait::class],
            'a missing method' => ['MissingLabels', BrokenRulesTrait::class],
            // A getter may be a relation of the model
            'a getter' => ['OwnMethod', 'getUserLabels()'],
        ];
    }

    #[DataProvider('invalidExternalLabelsProvider')]
    public function testGetExternalLabelsRejects(string $className, string $message): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage($message);

        $this->createGenerator()->getExternalLabels($className);
    }

    /**
     * @return array<string, array{ExternalMethods, list<string>, string}>
     */
    public static function generateReturnedArrayProvider(): array
    {
        return [
            'generated only' => [
                new ExternalMethods(),
                ["[['name'], 'required']", "[['name'], 'string']"],
                implode("\n", [
                    '[',
                    "            [['name'], 'required'],",
                    "            [['name'], 'string'],",
                    '        ]',
                ]),
            ],
            'nothing' => [new ExternalMethods(), [], '[]'],
            'before and after' => [
                new ExternalMethods(['trimRules'], ['emailRules', 'moreRules']),
                ["[['name'], 'required']"],
                implode("\n", [
                    '[',
                    '            ...$this->trimRules(),',
                    "            [['name'], 'required'],",
                    '            ...$this->emailRules(),',
                    '            ...$this->moreRules(),',
                    '        ]',
                ]),
            ],
            'methods only' => [
                new ExternalMethods(after: ['translatedLabels']),
                [],
                implode("\n", [
                    '[',
                    '            ...$this->translatedLabels(),',
                    '        ]',
                ]),
            ],
            'replace' => [new ExternalMethods(replace: 'allRules'), ["[['name'], 'required']"], '$this->allRules()'],
        ];
    }

    /**
     * @param list<string> $elements
     */
    #[DataProvider('generateReturnedArrayProvider')]
    public function testGenerateReturnedArray(ExternalMethods $methods, array $elements, string $expected): void
    {
        $this->assertSame($expected, Generator::generateReturnedArray($methods, $elements));
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function exportValueProvider(): array
    {
        return [
            'null' => [null, 'null'],
            'true' => [true, 'true'],
            'false' => [false, 'false'],
            'int' => [42, '42'],
            'float' => [1.5, '1.5'],
            'string' => ["it's", "'it\\'s'"],
            'empty array' => [[], '[]'],
            'list of scalars' => [['a', 1, null], "['a', 1, null]"],
            'map' => [
                ['a' => 1, 'b' => ['x', 'y']],
                implode("\n", [
                    '[',
                    "        'a' => 1,",
                    "        'b' => ['x', 'y'],",
                    '    ]',
                ]),
            ],
            'list of arrays' => [
                [['k' => 'v']],
                implode("\n", [
                    '[',
                    '        [',
                    "            'k' => 'v',",
                    '        ],',
                    '    ]',
                ]),
            ],
        ];
    }

    #[DataProvider('exportValueProvider')]
    public function testExportValue(mixed $value, string $expected): void
    {
        $this->assertSame($expected, Generator::exportValue($value, 4));
    }

    public function testExportValueRejectsAnObject(): void
    {
        $this->expectException(InvalidConfigException::class);

        Generator::exportValue(new stdClass(), 0);
    }

    /**
     * @param list<string> $columns The NOT NULL text or timestamp (*_at) columns, after an auto-increment id
     */
    private function createTable(string $name, array $columns): TableSchema
    {
        $table = new TableSchema();
        $table->name = $name;
        $table->fullName = $name;

        $id = new ColumnSchema();
        $id->name = 'id';
        $id->type = Schema::TYPE_INTEGER;
        $id->autoIncrement = true;
        $id->allowNull = false;
        $table->columns['id'] = $id;

        foreach ($columns as $columnName) {
            $column = new ColumnSchema();
            $column->name = $columnName;
            $column->type = str_ends_with($columnName, '_at') ? Schema::TYPE_TIMESTAMP : Schema::TYPE_TEXT;
            $column->allowNull = false;
            $table->columns[$columnName] = $column;
        }

        return $table;
    }
}
