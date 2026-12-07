<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use ValueError;
use app\components\helpers\RandomId;

use function array_map;
use function array_unique;
use function range;

final class RandomIdTest extends Unit
{
    public function testHexHasTheLengthInLowercaseHexDigits(): void
    {
        $this->assertMatchesRegularExpression('/\A[0-9a-f]{8}\z/', RandomId::hex());
        $this->assertMatchesRegularExpression('/\A[0-9a-f]{13}\z/', RandomId::hex(13));
    }

    public function testHexIsRandom(): void
    {
        // 100 values of 64 bits do not collide but by a chance of about 1 in 10^15
        $values = array_map(static fn (int $i): string => RandomId::hex(16), range(1, 100));
        $this->assertCount(100, array_unique($values));
    }

    public function testHexRejectsAnEmptyLength(): void
    {
        $this->expectException(ValueError::class);
        RandomId::hex(0);
    }
}
