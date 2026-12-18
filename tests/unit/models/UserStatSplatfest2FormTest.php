<?php

declare(strict_types=1);

namespace tests\models;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\models\UserStatSplatfest2Form;

/**
 * Tests which region the form asks for
 */
final class UserStatSplatfest2FormTest extends Unit
{
    #[DataProvider('regionKeyProvider')]
    public function testRegionKey(?string $expected, mixed $region): void
    {
        $this->assertSame($expected, UserStatSplatfest2Form::validateData(['region' => $region])->regionKey());
    }

    /**
     * @return array<string, array{string|null, mixed}>
     */
    public static function regionKeyProvider(): array
    {
        return [
            'a region' => ['jp', 'jp'],
            'no region' => [null, null],
            'an empty region' => [null, ''],
            'an unknown region' => [null, 'xx'],
            'not a string' => [null, ['jp']],
        ];
    }
}
