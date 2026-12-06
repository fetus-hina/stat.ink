<?php

declare(strict_types=1);

namespace tests\models\api\v3;

use Codeception\Test\Unit;
use app\models\api\v3\postBattle\TypeHelperTrait;
use stdClass;

final class TypeHelperTraitAttributesTest extends Unit
{
    /**
     * @return array<string, mixed>
     */
    private static function attributes(mixed $value): array
    {
        $helper = new class {
            use TypeHelperTrait;

            /**
             * @return array<string, mixed>
             */
            public static function call(mixed $value): array
            {
                return self::attributesVal($value);
            }
        };

        return $helper::call($value);
    }

    public function testArrayIsReturnedAsIs(): void
    {
        $this->assertSame(
            ['name' => 'foo', 'me' => 'yes', 'weapon' => null],
            self::attributes(['name' => 'foo', 'me' => 'yes', 'weapon' => null]),
        );
    }

    public function testNonStringKeysAreDropped(): void
    {
        $this->assertSame(['name' => 'foo'], self::attributes(['a', 'name' => 'foo', 2 => 'b']));
    }

    public function testNonArrayIsEmpty(): void
    {
        $this->assertSame([], self::attributes(null));
        $this->assertSame([], self::attributes('name'));
        $this->assertSame([], self::attributes(1));
        $this->assertSame([], self::attributes(new stdClass()));
    }
}
