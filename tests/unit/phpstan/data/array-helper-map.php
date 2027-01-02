<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\ArrayHelperMap;

use Generator;
use app\tests\unit\phpstan\data\ArrayHelperGetColumn\Child;
use app\tests\unit\phpstan\data\ArrayHelperGetColumn\Record;
use stdClass;
use yii\helpers\ArrayHelper;

use function PHPStan\Testing\assertType;

/**
 * @param list<array{key: string, name: string, count: int}> $rows
 * @param array<string, array{id: int, name: string}> $map
 * @param list<Record> $records
 * @param list<Child> $children
 * @param list<array{rate: float, name: string}> $floatRows
 * @param list<array{flag: bool, name: string}> $boolRows
 * @param list<array{tag: Child, name: string}> $objectRows
 * @param list<array<string, mixed>> $mixedRows
 * @param Generator<stdClass, array{id: int}> $generator
 * @param list<array{key?: string, name: string}> $optionalRows
 * @param list<MagicModel> $magicModels
 * @param list<NoIssetObject> $noIssetObjects
 * @param list<MagicRecord> $magicRecords
 * @param list<GetterObject> $getterObjects
 * @param list<OpenObject> $openObjects
 * @param list<UninitializedObject> $uninitializedObjects
 * @param 'name'|'count' $nameOrCount
 */
function run(
    array $rows,
    array $map,
    array $records,
    array $children,
    array $floatRows,
    array $boolRows,
    array $objectRows,
    array $mixedRows,
    Generator $generator,
    string $name,
    array $optionalRows,
    array $magicModels,
    array $noIssetObjects,
    array $magicRecords,
    array $getterObjects,
    array $openObjects,
    array $uninitializedObjects,
    ?string $maybeGroup,
    string $nameOrCount,
): void {
    // The keys are the values of $from, and the values are the values of $to
    assertType('array<string, string>', ArrayHelper::map($rows, 'key', 'name'));
    assertType('array<int, string>', ArrayHelper::map($rows, 'count', 'key'));
    assertType('array<int, string>', ArrayHelper::map($map, 'id', 'name'));
    assertType(
        'array<int, app\tests\unit\phpstan\data\ArrayHelperGetColumn\Child|null>',
        ArrayHelper::map($records, 'count', 'child'),
    );

    // Closures give the keys and the values
    assertType(
        'array<int, string>',
        ArrayHelper::map($children, static fn (Child $c): int => $c->count, static fn (Child $c): string => $c->name ?? ''),
    );

    // The value of $to may be any type, mixed included
    assertType('array<string, mixed>', ArrayHelper::map($mixedRows, static fn (array $r): string => $name, 'id'));

    // A null key becomes '', and a dotted path may be null through a null relation
    assertType("array<string, int>", ArrayHelper::map($children, 'name', 'count'));
    assertType("array<''|int, int>", ArrayHelper::map($records, 'child.count', 'count'));

    // A float key is truncated to an int, and a bool key becomes 0 or 1
    assertType('array<int, string>', ArrayHelper::map($floatRows, 'rate', 'name'));
    assertType('array<0|1, string>', ArrayHelper::map($boolRows, 'flag', 'name'));

    // The groups nest the result, converting their keys in the same way
    assertType('array<int, array<string, string>>', ArrayHelper::map($rows, 'key', 'name', 'count'));
    assertType(
        'array<string, array<int, int>>',
        ArrayHelper::map($children, 'count', 'count', static fn (Child $c): string => $c->name ?? ''),
    );

    // A missing key is null for getValue(), which becomes ''; array_column() (plain names without
    // groups) appends the elements without the key with an int key instead
    assertType("array<'', array<string, string>>", ArrayHelper::map($rows, 'key', 'name', 'tag'));
    assertType('array<int|string, string>', ArrayHelper::map($optionalRows, 'key', 'name'));

    // array_column() may also be used with names that are not constant
    assertType('array<int|string, mixed>', ArrayHelper::map($optionalRows, 'key', $name));
    assertType('array<string, int|string>', ArrayHelper::map($rows, 'key', $nameOrCount));

    // array_column() reads a magic property only when __isset() is true: an attribute of an
    // ActiveRecord that is not null, or a non-null property backed by a getter
    assertType('array<string, int>', ArrayHelper::map($magicRecords, 'key', 'id'));
    assertType('array<int|string, int>', ArrayHelper::map($magicRecords, 'name', 'id'));
    assertType('array<string, int>', ArrayHelper::map($getterObjects, 'key', 'id'));
    assertType('array<int|string, int>', ArrayHelper::map($magicModels, 'key', 'id'));

    // array_column() needs __isset() for a magic property, and skips a typed property without a
    // default while it is uninitialized
    assertType('array<int|string, int>', ArrayHelper::map($noIssetObjects, 'key', 'id'));
    assertType('array<int|string, int>', ArrayHelper::map($uninitializedObjects, 'key', 'id'));
    assertType('array<string, int>', ArrayHelper::map($uninitializedObjects, 'name', 'id'));

    // A subclass of a class that is not final may redeclare the property without a default or skip
    // the constructor that initializes it
    assertType('array<int|string, int>', ArrayHelper::map($openObjects, 'key', 'id'));
    assertType('array<int|string, int>', ArrayHelper::map($openObjects, 'name', 'id'));

    // The values are kept when the keys are unknown
    assertType('array<mixed>', ArrayHelper::map($mixedRows, 'id', 'name'));
    assertType('array<string>', ArrayHelper::map($objectRows, 'tag', 'name'));
    assertType('array<string>', ArrayHelper::map($rows, $name, 'name'));
    assertType('array<non-empty-array<string, string>>', ArrayHelper::map($objectRows, 'name', 'name', 'tag'));

    // A group that may be null may nest the result or not
    assertType('array<non-empty-array<string, string>>|array<string, string>', ArrayHelper::map($rows, 'key', 'name', $maybeGroup));

    // Non-array iterables keep the declared type
    assertType('array', ArrayHelper::map($generator, 'id', 'id'));

    // Subclasses that override map() may map the elements in another way
    assertType('array<mixed>', OverridingHelper::map($rows, 'key', 'name'));
}
