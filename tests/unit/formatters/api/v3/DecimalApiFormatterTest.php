<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\formatters\api\v3;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\formatters\api\v3\DecimalApiFormatter;
use yii\helpers\Json;

final class DecimalApiFormatterTest extends Unit
{
    /**
     * The value is a number of JSON with one fractional digit, as the numeric(n, 1) columns have
     */
    #[DataProvider('numberProvider')]
    public function testNumberIsJsonNumber(mixed $value, string $expected): void
    {
        $this->assertSame(
            '{"value":' . $expected . '}',
            Json::encode(['value' => DecimalApiFormatter::toJson($value)]),
        );
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function numberProvider(): array
    {
        return [
            // PDO gives the numeric columns of PostgreSQL as strings
            'numeric string' => ['52.3', '52.3'],
            'integral numeric string' => ['100.0', '100.0'],
            'zero' => ['0.0', '0.0'],
            'int' => [2000, '2000.0'],
            'float' => [44.1, '44.1'],
        ];
    }

    #[DataProvider('nonNumberProvider')]
    public function testNonNumberIsNull(mixed $value): void
    {
        $this->assertNull(DecimalApiFormatter::toJson($value));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function nonNumberProvider(): array
    {
        return [
            'null' => [null],
            'empty string' => [''],
            'not a number' => ['abc'],
        ];
    }
}
