<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\ArrayHelperIndex;

use Generator;
use app\tests\unit\phpstan\data\ArrayHelperGetColumn\Child;
use app\tests\unit\phpstan\data\ArrayHelperGetColumn\Record;
use stdClass;
use yii\helpers\ArrayHelper;

use function PHPStan\Testing\assertType;

/**
 * @param list<array{key: string, count: int}> $rows
 * @param array<string, array{id: int}> $map
 * @param list<Record> $records
 * @param list<Child> $children
 * @param list<array{rate: float}> $floatRows
 * @param list<array{flag: bool}> $boolRows
 * @param list<array{tag: Child}> $objectRows
 * @param list<array<string, mixed>> $mixedRows
 * @param Generator<stdClass, array{id: int}> $generator
 * @param non-empty-list<array{key: string}> $nonEmptyRows
 * @param non-empty-list<Child> $nonEmptyChildren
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
    array $nonEmptyRows,
    array $nonEmptyChildren,
): void {
    // The keys are the values of the key, and the values are the elements
    assertType('array<string, array{key: string, count: int}>', ArrayHelper::index($rows, 'key'));
    assertType('array<int, array{key: string, count: int}>', ArrayHelper::index($rows, 'count'));
    assertType('array<int, array{id: int}>', ArrayHelper::index($map, 'id'));
    assertType('array<int, app\tests\unit\phpstan\data\ArrayHelperGetColumn\Record>', ArrayHelper::index($records, 'count'));

    // A closure gives the key
    assertType(
        'array<int, app\tests\unit\phpstan\data\ArrayHelperGetColumn\Child>',
        ArrayHelper::index($children, static fn (Child $c): int => $c->count),
    );

    // The elements whose key is null are skipped, so the null is not a key
    assertType('array<string, app\tests\unit\phpstan\data\ArrayHelperGetColumn\Child>', ArrayHelper::index($children, 'name'));
    assertType('array<int, app\tests\unit\phpstan\data\ArrayHelperGetColumn\Record>', ArrayHelper::index($records, 'child.count'));

    // A float key is converted to a string, which is an int key for an integral float such as 1.0
    // ("1"), and a bool key becomes 0 or 1 as an array key
    assertType('array<int|string, array{rate: float}>', ArrayHelper::index($floatRows, 'rate'));
    assertType('non-empty-array<int|string, array{rate: 1.0}>', ArrayHelper::index([['rate' => 1.0]], 'rate'));
    assertType('array<0|1, array{flag: bool}>', ArrayHelper::index($boolRows, 'flag'));

    // A non-empty array stays non-empty when no key can be null
    assertType('non-empty-array<string, array{key: string}>', ArrayHelper::index($nonEmptyRows, 'key'));
    assertType('array<string, app\tests\unit\phpstan\data\ArrayHelperGetColumn\Child>', ArrayHelper::index($nonEmptyChildren, 'name'));

    // The elements are kept when the key is unknown
    assertType('array<array<string, mixed>>', ArrayHelper::index($mixedRows, 'id'));
    assertType('array<array{tag: app\tests\unit\phpstan\data\ArrayHelperGetColumn\Child}>', ArrayHelper::index($objectRows, 'tag'));
    assertType('array<array{key: string, count: int}>', ArrayHelper::index($rows, $name));

    // The groups nest the result: lists of the elements without a key
    assertType('array<string, non-empty-list<array{key: string, count: int}>>', ArrayHelper::index($rows, null, 'key'));
    assertType('array<int, non-empty-array<string, array{key: string, count: int}>>', ArrayHelper::index($rows, 'key', 'count'));
    assertType('array<int, non-empty-array<string, array{key: string, count: int}>>', ArrayHelper::index($rows, 'key', ['count']));

    // Non-array iterables keep the declared type
    assertType('array', ArrayHelper::index($generator, 'id'));

    // No groups keep the inferred type
    assertType('array<string, array{key: string, count: int}>', ArrayHelper::index($rows, 'key', []));

    // Subclasses that override index() may index the elements in another way
    assertType('array<mixed>', OverridingHelper::index($rows, 'key'));
}
