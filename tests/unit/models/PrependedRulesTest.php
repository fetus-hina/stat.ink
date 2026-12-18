<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\models;

use Codeception\Test\Unit;
use app\models\BlogEntry;
use app\models\LoginWithTwitter;
use app\models\SalmonStats2;
use app\models\User;

use function str_repeat;

/**
 * The rules that the traits prepend normalize the values before the generated rules validate them
 */
final class PrependedRulesTest extends Unit
{
    public function testUserFriendCodeIsNormalizedBeforeItsLengthIsChecked(): void
    {
        // 17 characters, which the generated rule (max 12) rejects unless the separators are removed first
        $user = new User(['sw_friend_code' => 'SW-1234-5678-9012']);

        $this->assertTrue($user->validate(['sw_friend_code']));
        $this->assertSame('123456789012', $user->sw_friend_code);
    }

    public function testUserFriendCodeIsTwelveDigits(): void
    {
        $user = new User(['sw_friend_code' => '1234-5678']);

        $this->assertFalse($user->validate(['sw_friend_code']));
    }

    public function testBlogEntryUuidIsNormalized(): void
    {
        $entry = new BlogEntry(['uuid' => '6BA7B810-9DAD-11D1-80B4-00C04FD430C8']);
        $entry->validate(['uuid']);

        $this->assertSame('6ba7b810-9dad-11d1-80b4-00c04fd430c8', $entry->uuid);
        $this->assertFalse($entry->hasErrors('uuid'));
    }

    public function testLoginWithTwitterNameFitsAndDefaultsToTheScreenName(): void
    {
        $login = new LoginWithTwitter(['screen_name' => 'fetus_hina', 'name' => ' ']);
        $login->validate(['name']);

        $this->assertSame('@fetus_hina', $login->name);

        // The generated rule (max 32) accepts the name cut to 32 characters
        $login = new LoginWithTwitter(['screen_name' => 'fetus_hina', 'name' => str_repeat('あ', 40)]);

        $this->assertTrue($login->validate(['name']));
        $this->assertSame(str_repeat('あ', 32), $login->name);
    }

    public function testSalmonStats2TakesAsOfInUnixTime(): void
    {
        $stats = new SalmonStats2(['as_of' => '1546300800']);

        $this->assertTrue($stats->validate(['as_of']));
        $this->assertIsString($stats->as_of);
        $this->assertNotSame('1546300800', $stats->as_of);
    }
}
