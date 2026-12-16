<?php

declare(strict_types=1);

namespace tests\models;

use Codeception\Test\Unit;
use app\models\Environment;
use app\models\User;

/**
 * Tests User::toProfileJsonArray(), the profile of the user in the API responses
 */
final class UserProfileJsonTest extends Unit
{
    public function testFilledProfile(): void
    {
        $env = new Environment();
        $env->text = 'Capture board';

        $user = new User();
        $user->nnid = 'nnid-123';
        $user->sw_friend_code = '123456789012';
        $user->twitter = 'statink';
        $user->ikanakama = 42;
        $user->ikanakama2 = 1234;
        $user->populateRelation('env', $env);

        $this->assertSame(
            [
                'nnid' => 'nnid-123',
                'friend_code' => 'SW-1234-5678-9012',
                'twitter' => 'statink',
                'ikanakama' => null,
                'ikanakama2' => 'https://ikanakama.ink/users/1234',
                'environment' => 'Capture board',
            ],
            $user->toProfileJsonArray(),
        );
    }

    public function testEmptyProfile(): void
    {
        $user = new User();
        $user->nnid = '';
        $user->sw_friend_code = null;
        $user->twitter = null;
        $user->ikanakama2 = 0;
        $user->populateRelation('env', null);

        $this->assertSame(
            [
                'nnid' => null,
                'friend_code' => null,
                'twitter' => null,
                'ikanakama' => null,
                'ikanakama2' => null,
                'environment' => null,
            ],
            $user->toProfileJsonArray(),
        );
    }
}
