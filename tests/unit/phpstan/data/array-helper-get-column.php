<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\ArrayHelperGetColumn;

use Exception;
use Generator;
use stdClass;
use yii\helpers\ArrayHelper;

use function PHPStan\Testing\assertType;

/**
 * @param list<array{key: string, name: string}> $rows
 * @param array<string, array{count: int}> $map
 * @param array<int, Record> $records
 * @param list<Child> $children
 * @param array<string, array{count: int}|Child> $mixedElements
 * @param array<string, array{a?: int}> $optional
 * @param array<string, mixed> $mixedMap
 * @param array<string, array<string, mixed>> $mixedRows
 * @param Generator<stdClass, array{count: int}> $generator
 * @param non-empty-list<array{key: string}> $nonEmptyRows
 * @param non-empty-array<string, array{count: int}> $nonEmptyMap
 */
function run(
    array $rows,
    array $map,
    array $records,
    array $children,
    array $mixedElements,
    array $optional,
    array $mixedMap,
    array $mixedRows,
    bool $keepKeys,
    Generator $generator,
    string $name,
    array $nonEmptyRows,
    array $nonEmptyMap,
): void {
    // Keys are kept by default, and dropped with $keepKeys = false
    assertType('list<string>', ArrayHelper::getColumn($rows, 'key'));
    assertType('list<string>', ArrayHelper::getColumn($rows, 'key', false));
    assertType('array<string, int>', ArrayHelper::getColumn($map, 'count'));
    assertType('array<string, int>', ArrayHelper::getColumn($map, 'count', true));

    // A list stays a list, and a non-empty array stays non-empty
    assertType('non-empty-list<string>', ArrayHelper::getColumn($nonEmptyRows, 'key'));
    assertType('non-empty-list<string>', ArrayHelper::getColumn($nonEmptyRows, 'key', false));
    assertType('non-empty-array<string, int>', ArrayHelper::getColumn($nonEmptyMap, 'count'));
    assertType('non-empty-list<int>', ArrayHelper::getColumn($nonEmptyMap, 'count', false));

    // Elements are read as ArrayHelper::getValue() reads them
    assertType('array<int, int>', ArrayHelper::getColumn($records, 'count'));
    assertType('array<int, int|null>', ArrayHelper::getColumn($records, 'child.count'));
    assertType('list<string|null>', ArrayHelper::getColumn($children, 'name', false));
    assertType('array<string, int>', ArrayHelper::getColumn($mixedElements, 'count'));
    assertType('array<string, int|null>', ArrayHelper::getColumn($optional, 'a'));
    assertType('array<string, null>', ArrayHelper::getColumn($map, 'missing'));

    // Closures return what the closure returns
    assertType('list<string>', ArrayHelper::getColumn($children, fn (Child $c): string => $c->name ?? '', false));

    // The keys are kept also when the values are mixed, or arrays of unknown elements
    assertType('array<string, mixed>', ArrayHelper::getColumn($mixedMap, 'foo'));
    assertType('array<string, mixed>', ArrayHelper::getColumn($mixedRows, 'foo'));
    assertType('array<string, array>', ArrayHelper::getColumn($map, fn (array $row): array => $row));
    assertType('array<int, array<string, mixed>>', ArrayHelper::getColumn($records, fn (Record $r): array => $r->attributes));

    // The keys may be kept or dropped when $keepKeys is unknown
    assertType('array<string, int>|list<int>', ArrayHelper::getColumn($map, 'count', $keepKeys));

    // Closures that never return leave only the empty array possible
    assertType('array<string, never>', ArrayHelper::getColumn($map, fn (array $row): never => throw new Exception()));

    // A non-constant name may be a dotted path, so the values are unknown
    assertType('array<string, mixed>', ArrayHelper::getColumn($map, $name));

    // Subclasses that override getColumn() may read the elements in another way, so the declared type
    // of the override is kept
    assertType('array<mixed>', OverridingHelper::getColumn($map, 'count'));

    // Non-array iterables are not what getColumn() takes, and their keys may not be array keys
    assertType('array', ArrayHelper::getColumn($generator, 'count'));
}
