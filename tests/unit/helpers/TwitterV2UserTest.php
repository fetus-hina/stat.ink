<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\helpers\TwitterV2User;

final class TwitterV2UserTest extends Unit
{
    public function testFromResponse(): void
    {
        // The ID comes as a string
        $this->assertSame(
            ['id' => 12345, 'username' => 'statink', 'name' => 'stat.ink'],
            TwitterV2User::fromResponse([
                'data' => ['id' => '12345', 'username' => 'statink', 'name' => 'stat.ink'],
            ]),
        );
    }

    public function testFromResponseWithoutNames(): void
    {
        $this->assertSame(
            ['id' => 12345, 'username' => null, 'name' => null],
            TwitterV2User::fromResponse(['data' => ['id' => '12345']]),
        );
    }

    #[DataProvider('provideNoUser')]
    public function testFromResponseWithoutUser(mixed $json): void
    {
        $this->assertNull(TwitterV2User::fromResponse($json));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function provideNoUser(): array
    {
        return [
            'not an object' => ['error'],
            'no data' => [['errors' => [['message' => 'Unauthorized']]]],
            'data is not an object' => [['data' => 'x']],
            'no ID' => [['data' => ['username' => 'statink']]],
            'non-numeric ID' => [['data' => ['id' => 'abc']]],
        ];
    }
}
