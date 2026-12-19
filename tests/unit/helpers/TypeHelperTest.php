<?php

declare(strict_types=1);

namespace tests\helpers;

use ArrayObject;
use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Override;
use Stringable;
use TypeError;
use app\components\helpers\TypeHelper;
use stdClass;

use function get_debug_type;
use function var_export;

use const INF;
use const NAN;

final class TypeHelperTest extends Unit
{
    public function testStringFromString(): void
    {
        $this->assertSame('hello', TypeHelper::string('hello'));
    }

    public function testStringFromStringable(): void
    {
        $obj = new class implements Stringable {
            public function __toString(): string
            {
                return 'stringable';
            }
        };
        $this->assertSame('stringable', TypeHelper::string($obj));
    }

    public function testStringRejectsNonString(): void
    {
        // Numbers must NOT be silently coerced (use stringOrNull for that).
        $this->expectException(TypeError::class);
        TypeHelper::string(123);
    }

    public function testStringOrNullCoercesScalars(): void
    {
        $this->assertSame('123', TypeHelper::stringOrNull(123));
        $this->assertSame('1.5', TypeHelper::stringOrNull(1.5));
        $this->assertSame('1', TypeHelper::stringOrNull(true));
        $this->assertNull(TypeHelper::stringOrNull(null));
        $this->assertNull(TypeHelper::stringOrNull([]));
        $this->assertNull(TypeHelper::stringOrNull(new stdClass()));
    }

    public function testStringOrEmptyCastsScalarsLikeStringCast(): void
    {
        $this->assertSame('abc', TypeHelper::stringOrEmpty('abc'));
        $this->assertSame('123', TypeHelper::stringOrEmpty(123));
        $this->assertSame('1.5', TypeHelper::stringOrEmpty(1.5));
        $this->assertSame('1', TypeHelper::stringOrEmpty(true));
        $this->assertSame('', TypeHelper::stringOrEmpty(false));
        $this->assertSame('', TypeHelper::stringOrEmpty(null));
    }

    public function testStringOrEmptyCastsStringable(): void
    {
        $obj = new class implements Stringable {
            public function __toString(): string
            {
                return 'stringable';
            }
        };
        $this->assertSame('stringable', TypeHelper::stringOrEmpty($obj));
    }

    public function testStringOrEmptyReturnsEmptyForOtherValues(): void
    {
        $this->assertSame('', TypeHelper::stringOrEmpty([]));
        $this->assertSame('', TypeHelper::stringOrEmpty(['x']));
        $this->assertSame('', TypeHelper::stringOrEmpty(new stdClass()));
    }

    public function testIntFromInt(): void
    {
        $this->assertSame(42, TypeHelper::int(42));
    }

    public function testIntFromNumericString(): void
    {
        $this->assertSame(42, TypeHelper::int('42'));
        $this->assertSame(-1, TypeHelper::int('-1'));
    }

    public function testIntRejectsNonInteger(): void
    {
        $this->expectException(TypeError::class);
        TypeHelper::int('not-a-number');
    }

    public function testIntOrNullReturnsNullForUnparseable(): void
    {
        $this->assertNull(TypeHelper::intOrNull(null));
        $this->assertNull(TypeHelper::intOrNull('abc'));
        $this->assertNull(TypeHelper::intOrNull('1.5'));
        $this->assertSame(7, TypeHelper::intOrNull('7'));
        $this->assertSame(7, TypeHelper::intOrNull(7));
    }

    public function testFloatFromFloatAndString(): void
    {
        $this->assertSame(1.5, TypeHelper::float(1.5));
        $this->assertSame(1.5, TypeHelper::float('1.5'));
    }

    public function testFloatRejectsNonFloat(): void
    {
        $this->expectException(TypeError::class);
        TypeHelper::float('not-a-number');
    }

    public function testFloatOrNull(): void
    {
        $this->assertNull(TypeHelper::floatOrNull(null));
        $this->assertNull(TypeHelper::floatOrNull('abc'));
        $this->assertSame(2.5, TypeHelper::floatOrNull('2.5'));
        $this->assertSame(2.5, TypeHelper::floatOrNull(2.5));
    }

    public function testNumericOrNullKeepsTheRepresentation(): void
    {
        $this->assertSame(3, TypeHelper::numericOrNull(3));
        $this->assertSame(1.5, TypeHelper::numericOrNull(1.5));
        $this->assertSame('5.3333333333333333', TypeHelper::numericOrNull('5.3333333333333333'));
        $this->assertSame('1e3', TypeHelper::numericOrNull('1e3'));
        $this->assertSame(' 1', TypeHelper::numericOrNull(' 1'));
        $this->assertNull(TypeHelper::numericOrNull(null));
    }

    public function testNumericOrNullRejectsNonNumeric(): void
    {
        foreach (['abc', '', true, [1], NAN, INF] as $value) {
            try {
                TypeHelper::numericOrNull($value);
                $this->fail('TypeError was not thrown for ' . var_export($value, true));
            } catch (TypeError) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testUrlValid(): void
    {
        $this->assertSame(
            'https://example.com/path',
            TypeHelper::url('https://example.com/path'),
        );
    }

    public function testUrlRejectsPathlessUrl(): void
    {
        // FILTER_FLAG_PATH_REQUIRED rejects host-only URLs.
        $this->expectException(TypeError::class);
        TypeHelper::url('https://example.com');
    }

    public function testUrlRejectsInvalidString(): void
    {
        $this->expectException(TypeError::class);
        TypeHelper::url('not a url');
    }

    public function testArrayPassesThrough(): void
    {
        $this->assertSame([1, 2, 3], TypeHelper::array([1, 2, 3]));
    }

    public function testArrayRejectsNonArray(): void
    {
        $this->expectException(TypeError::class);
        TypeHelper::array('not array');
    }

    public function testArrayOrNull(): void
    {
        $this->assertSame(['a' => 1], TypeHelper::arrayOrNull(['a' => 1]));
        $this->assertSame([], TypeHelper::arrayOrNull([]));
        $this->assertNull(TypeHelper::arrayOrNull('abc'));
        $this->assertNull(TypeHelper::arrayOrNull(null));
    }

    public function testStringKeyedKeepsTheStringKeysInOrder(): void
    {
        $this->assertSame(
            ['b' => 2, 'a' => [1], 'c' => null],
            TypeHelper::stringKeyed(['b' => 2, 'a' => [1], 'c' => null]),
        );
        $this->assertSame([], TypeHelper::stringKeyed([]));
    }

    public function testStringKeyedDropsTheIntegerKeys(): void
    {
        // A numeric string key such as "0" is an integer key in PHP
        $this->assertSame(['a' => 1], TypeHelper::stringKeyed([0 => 'x', 'a' => 1, '1' => 'y']));
        $this->assertSame([], TypeHelper::stringKeyed(['x', 'y']));
    }

    public function testArrayOfReturnsTheArrayWhenEveryElementMatches(): void
    {
        $a = new stdClass();
        $b = new stdClass();
        $this->assertSame(['x' => $a, 'y' => $b], TypeHelper::arrayOf(['x' => $a, 'y' => $b], stdClass::class));
        $this->assertSame([], TypeHelper::arrayOf([], stdClass::class));
    }

    public function testArrayOfRejectsNonArrayAndMismatchedElements(): void
    {
        foreach ([null, 'abc', new stdClass(), [new stdClass(), 'abc'], [new ArrayObject()]] as $value) {
            try {
                TypeHelper::arrayOf($value, stdClass::class);
                $this->fail('TypeError was not thrown for ' . get_debug_type($value));
            } catch (TypeError) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testInstanceOfReturnsObjectOnMatch(): void
    {
        $obj = new ArrayObject();
        $this->assertSame($obj, TypeHelper::instanceOf($obj, ArrayObject::class));
    }

    public function testInstanceOfRejectsMismatch(): void
    {
        $this->expectException(TypeError::class);
        TypeHelper::instanceOf(new stdClass(), ArrayObject::class);
    }

    /**
     * The expected values are those of the loose comparison $value == '' in PHP 8
     */
    #[DataProvider('provideIsBlank')]
    public function testIsBlankMatchesTheLooseComparisonWithAnEmptyString(mixed $value, bool $expected): void
    {
        $this->assertSame($expected, TypeHelper::isBlank($value));
    }

    /**
     * @return array<string, array{mixed, bool}>
     */
    public static function provideIsBlank(): array
    {
        return [
            'null' => [null, true],
            'false' => [false, true],
            'empty string' => ['', true],
            'empty Stringable' => [self::stringable(''), true],
            'zero string' => ['0', false],
            'zero' => [0, false],
            'empty array' => [[], false],
            'string' => ['a', false],
            'Stringable' => [self::stringable('a'), false],
        ];
    }

    #[DataProvider('provideIsBlankOrEmptyArray')]
    public function testIsBlankOrEmptyArray(mixed $value, bool $expected): void
    {
        $this->assertSame($expected, TypeHelper::isBlankOrEmptyArray($value));
    }

    /**
     * @return array<string, array{mixed, bool}>
     */
    public static function provideIsBlankOrEmptyArray(): array
    {
        return [
            'null' => [null, true],
            'false' => [false, true],
            'empty string' => ['', true],
            'empty array' => [[], true],
            'empty Stringable' => [self::stringable(''), true],
            'zero string' => ['0', false],
            'zero' => [0, false],
            'zero float' => [0.0, false],
            'true' => [true, false],
            'array' => [[null], false],
            'string' => ['a', false],
            'object' => [new stdClass(), false],
        ];
    }

    #[DataProvider('provideNonEmptyStringOrNull')]
    public function testNonEmptyStringOrNull(string|false|null $value, ?string $expected): void
    {
        $this->assertSame($expected, TypeHelper::nonEmptyStringOrNull($value));
    }

    /**
     * @return array<string, array{string|false|null, string|null}>
     */
    public static function provideNonEmptyStringOrNull(): array
    {
        return [
            'string' => ['a', 'a'],
            'zero string' => ['0', '0'],
            'space' => [' ', ' '],
            'empty string' => ['', null],
            'false' => [false, null],
            'null' => [null, null],
        ];
    }

    private static function stringable(string $value): Stringable
    {
        return new class ($value) implements Stringable {
            public function __construct(private readonly string $value)
            {
            }

            #[Override]
            public function __toString(): string
            {
                return $this->value;
            }
        };
    }
}
