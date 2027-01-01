<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

use function in_array;
use function password_algos;
use function str_starts_with;

/**
 * The algorithms that hash the passwords; the values are the algorithm IDs of password_hash()
 *
 * The cases are written from stronger to weaker, which strongest() follows. The IDs are strings,
 * because PHP defines PASSWORD_ARGON2I and PASSWORD_ARGON2ID only when it is built with Argon2.
 */
enum PasswordAlgorithm: string
{
    case Argon2id = 'argon2id';
    case Argon2i = 'argon2i';
    case Bcrypt = '2y';

    /**
     * The strongest algorithm of the given ones, which are this runtime's by default
     *
     * @param list<string>|null $available The algorithm IDs as password_algos() gives them
     */
    public static function strongest(?array $available = null): self
    {
        $available ??= password_algos();
        foreach (self::cases() as $algo) {
            if (in_array($algo->value, $available, true)) {
                return $algo;
            }
        }

        // PHP has bcrypt in every build
        return self::Bcrypt;
    }

    /**
     * The algorithm that made the hash, or null for an unknown one
     */
    public static function fromHash(string $hash): ?self
    {
        foreach (self::cases() as $algo) {
            foreach ($algo->prefixes() as $prefix) {
                if (str_starts_with($hash, $prefix)) {
                    return $algo;
                }
            }
        }

        return null;
    }

    /**
     * The prefixes of the hashes that the algorithm makes
     *
     * @return non-empty-list<string>
     */
    public function prefixes(): array
    {
        return match ($this) {
            self::Argon2id => ['$argon2id$'],
            self::Argon2i => ['$argon2i$'],
            self::Bcrypt => ['$2y$', '$2x$', '$2a$', '$2b$', '$2$'],
        };
    }
}
