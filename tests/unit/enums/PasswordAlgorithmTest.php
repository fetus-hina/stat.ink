<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\enums;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\enums\PasswordAlgorithm;

use function password_get_info;
use function password_hash;

use const PASSWORD_BCRYPT;

final class PasswordAlgorithmTest extends Unit
{
    /**
     * @param list<string> $available
     */
    #[DataProvider('provideAvailableAlgorithms')]
    public function testStrongest(PasswordAlgorithm $expected, array $available): void
    {
        $this->assertSame($expected, PasswordAlgorithm::strongest($available));
    }

    /**
     * @return array<string, array{PasswordAlgorithm, list<string>}>
     */
    public static function provideAvailableAlgorithms(): array
    {
        return [
            'all' => [PasswordAlgorithm::Argon2id, ['2y', 'argon2i', 'argon2id']],
            'no argon2id' => [PasswordAlgorithm::Argon2i, ['2y', 'argon2i']],
            'bcrypt only' => [PasswordAlgorithm::Bcrypt, ['2y']],
            'unknown algorithms are ignored' => [PasswordAlgorithm::Bcrypt, ['2y', 'unknown']],
        ];
    }

    /**
     * The algorithm of this runtime is one that password_hash() takes
     */
    public function testStrongestOfThisRuntime(): void
    {
        $algo = PasswordAlgorithm::strongest();
        $this->assertSame($algo->value, password_get_info(password_hash('x', $algo->value))['algo']);
    }

    public function testBcryptIsPasswordBcrypt(): void
    {
        $this->assertSame(PASSWORD_BCRYPT, PasswordAlgorithm::Bcrypt->value);
    }

    #[DataProvider('provideHashes')]
    public function testFromHash(?PasswordAlgorithm $expected, string $hash): void
    {
        $this->assertSame($expected, PasswordAlgorithm::fromHash($hash));
    }

    /**
     * @return array<string, array{PasswordAlgorithm|null, string}>
     */
    public static function provideHashes(): array
    {
        return [
            'argon2id' => [PasswordAlgorithm::Argon2id, '$argon2id$v=19$m=65536,t=4,p=1$c2FsdA$aGFzaA'],
            'argon2i' => [PasswordAlgorithm::Argon2i, '$argon2i$v=19$m=65536,t=4,p=1$c2FsdA$aGFzaA'],
            '2y' => [PasswordAlgorithm::Bcrypt, '$2y$10$abcdefghijklmnopqrstuv'],
            '2a' => [PasswordAlgorithm::Bcrypt, '$2a$10$abcdefghijklmnopqrstuv'],
            '2b' => [PasswordAlgorithm::Bcrypt, '$2b$10$abcdefghijklmnopqrstuv'],
            '2x' => [PasswordAlgorithm::Bcrypt, '$2x$10$abcdefghijklmnopqrstuv'],
            '2' => [PasswordAlgorithm::Bcrypt, '$2$10$abcdefghijklmnopqrstuv'],
            'unknown' => [null, '$1$salt$hash'],
            'empty' => [null, ''],
        ];
    }
}
