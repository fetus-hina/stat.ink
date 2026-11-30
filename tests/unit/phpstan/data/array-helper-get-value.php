<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\ArrayHelperGetValue;

use yii\helpers\ArrayHelper;

use function PHPStan\Testing\assertType;

/**
 * @param array{a: int, b: array{c: string}, 'x.y': bool, 0: string} $shape
 * @param array{a?: int} $optional
 * @param array<string, int> $map
 * @param array<string, Child> $children
 * @param array<string, array{count: int}> $nested
 * @param array<string, mixed> $mixedMap
 * @param list<string> $list
 * @param array{a: int}|null $nullableShape
 * @param array{count: int}|Child $arrayOrObject
 * @param array<string, Record> $records
 */
function run(
    array $shape,
    array $optional,
    array $map,
    array $children,
    array $nested,
    array $mixedMap,
    array $list,
    ?array $nullableShape,
    array|Child $arrayOrObject,
    Holder $holder,
    Bag $bag,
    Record $record,
    Plain $plain,
    string $string,
    array $records,
    string $key,
    mixed $mixed,
): void {
    // Constant keys on an array shape
    assertType('int', ArrayHelper::getValue($shape, 'a'));
    assertType('string', ArrayHelper::getValue($shape, 0));
    assertType('string', ArrayHelper::getValue($shape, '0'));

    // A missing key returns the default
    assertType('null', ArrayHelper::getValue($shape, 'missing'));
    assertType("'def'", ArrayHelper::getValue($shape, 'missing', 'def'));

    // An optional key may return the default
    assertType('int|null', ArrayHelper::getValue($optional, 'a'));
    assertType('int', ArrayHelper::getValue($optional, 'a', 0));

    // Dotted paths, and a key that contains a dot itself
    assertType('string', ArrayHelper::getValue($shape, 'b.c'));
    assertType('null', ArrayHelper::getValue($shape, 'b.missing'));
    assertType('bool', ArrayHelper::getValue($shape, 'x.y'));

    // Paths given as an array
    assertType('string', ArrayHelper::getValue($shape, ['b', 'c']));
    assertType('int', ArrayHelper::getValue($nested, [$key, 'count'], 0));
    assertType('int', ArrayHelper::getValue($children, [$key, 'count'], 0));

    // General arrays may lack the key
    assertType('int|null', ArrayHelper::getValue($map, 'foo'));
    assertType('int', ArrayHelper::getValue($map, 'foo', 0));
    assertType('int', ArrayHelper::getValue($map, $key, 0));
    assertType('string|null', ArrayHelper::getValue($list, 0));
    assertType('string|null', ArrayHelper::getValue($list, '0'));
    assertType('mixed', ArrayHelper::getValue($mixedMap, 'foo'));

    // Object properties, including magic ones and nullable relations
    assertType('int', ArrayHelper::getValue($holder, 'child.count'));
    assertType('string|null', ArrayHelper::getValue($holder, 'child.name'));
    assertType('float', ArrayHelper::getValue($holder, 'magic'));
    assertType('int|null', ArrayHelper::getValue($holder, 'nullableChild.count'));
    assertType('int', ArrayHelper::getValue($holder, 'nullableChild.count', 0));
    assertType('int', ArrayHelper::getValue($holder, ['nullableChild', 'count'], 0));

    // Objects of non-final classes, but only their public properties
    assertType('int', ArrayHelper::getValue($plain, 'count'));
    assertType('mixed', ArrayHelper::getValue($plain, 'secret'));

    // Models are looked up by their properties, though they implement ArrayAccess
    assertType('int', ArrayHelper::getValue($record, 'count'));
    assertType('int|null', ArrayHelper::getValue($record, 'child.count'));
    assertType('int', ArrayHelper::getValue($records, [$key, 'count'], 0));

    // Nullable and union inputs
    assertType('int|null', ArrayHelper::getValue($nullableShape, 'a'));
    assertType('int', ArrayHelper::getValue($nullableShape, 'a', 0));
    assertType('int', ArrayHelper::getValue($arrayOrObject, 'count'));

    // A dotted key path on a missing element continues on the default
    assertType('5', ArrayHelper::getValue($string, 'a.b', ['b' => 5]));
    assertType('5', ArrayHelper::getValue($nullableShape, 'x.b', ['b' => 5]));

    // Closure keys return what the closure returns
    assertType('string', ArrayHelper::getValue($map, fn (array $a): string => $key));

    // Unknown cases keep the declared type
    assertType('mixed', ArrayHelper::getValue($mixed, 'foo'));
    assertType('mixed', ArrayHelper::getValue($holder, 'undefined'));
    assertType('mixed', ArrayHelper::getValue($holder, $key));
    assertType('mixed', ArrayHelper::getValue($bag, 'foo'));
}
