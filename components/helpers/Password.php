<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use NoDiscard;
use SensitiveParameter;
use Yii;
use app\enums\PasswordAlgorithm;

use function base64_encode;
use function hash;
use function password_hash;
use function password_needs_rehash;
use function password_verify;
use function rtrim;
use function substr;

final class Password
{
    private static ?string $dummyHash = null;

    public static function hash(#[SensitiveParameter] string $password): string
    {
        $algo = PasswordAlgorithm::strongest();
        return password_hash(
            self::preprocess($password, $algo),
            $algo->value,
        );
    }

    #[NoDiscard('the result is the outcome of the check')]
    public static function verify(#[SensitiveParameter] string $password, string $hash): bool
    {
        return password_verify(
            self::preprocess($password, PasswordAlgorithm::fromHash($hash)),
            $hash,
        );
    }

    /**
     * Returns a hash of a fixed string, for equalizing the timing of password
     * verification when there is no real hash to compare against
     */
    public static function dummyHash(): string
    {
        // Hashing takes as long as verifying, so the hash is cached to avoid
        // doubling the time of the first verification in a request
        return self::$dummyHash ??= TypeHelper::string(
            Yii::$app->cache->getOrSet(
                [__METHOD__, PasswordAlgorithm::strongest()->value],
                static fn (): string => self::hash('dummy-password-for-timing-equalization'),
                86400 * 30,
            ),
        );
    }

    public static function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PasswordAlgorithm::strongest()->value);
    }

    /**
     * The password as it is hashed: bcrypt reads only 72 bytes, so its input starts with a digest
     * of the whole password
     */
    private static function preprocess(#[SensitiveParameter] string $password, ?PasswordAlgorithm $algo): string
    {
        if ($algo !== PasswordAlgorithm::Bcrypt) {
            return $password;
        }

        $hash = rtrim(base64_encode(hash('sha256', $password, true)), '=');
        return substr("{$hash}:{$password}", 0, 72);
    }
}
