<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use app\components\helpers\Password;
use app\enums\PasswordAlgorithm;

use function password_get_info;
use function password_hash;
use function str_repeat;

use const PASSWORD_BCRYPT;

final class PasswordTest extends Unit
{
    /**
     * The hash is made with the strongest algorithm of this runtime, and verifies the password
     */
    public function testHashAndVerify(): void
    {
        $hash = Password::hash('correct horse battery staple');

        $this->assertSame(PasswordAlgorithm::strongest()->value, password_get_info($hash)['algo']);
        $this->assertTrue(Password::verify('correct horse battery staple', $hash));
        $this->assertFalse(Password::verify('wrong password', $hash));
        $this->assertFalse(Password::needsRehash($hash));
    }

    /**
     * A bcrypt hash of the old format, made of the SHA-256 of the password and the password, still
     * verifies, and needs a rehash when a stronger algorithm is available
     */
    public function testVerifyBcryptHash(): void
    {
        // The password is longer than the 72 bytes that bcrypt reads
        $password = str_repeat('a', 80);
        $hash = password_hash(
            'D0XoWPvEF2zfTkEfiCge3vw5CuWv598PRM2Sl/CmRYA:' . str_repeat('a', 28),
            PASSWORD_BCRYPT,
        );

        $this->assertTrue(Password::verify($password, $hash));
        $this->assertFalse(Password::verify(str_repeat('a', 79), $hash));
        $this->assertSame(PasswordAlgorithm::strongest() !== PasswordAlgorithm::Bcrypt, Password::needsRehash($hash));
    }
}
