<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use InvalidArgumentException;
use RuntimeException;

use function base64_decode;
use function base64_encode;
use function hash_hkdf;
use function openssl_decrypt;
use function openssl_encrypt;
use function preg_match;
use function random_bytes;
use function rtrim;
use function str_starts_with;
use function strlen;
use function strtr;
use function substr;

use const OPENSSL_RAW_DATA;

/**
 * Encrypts and decrypts the GeoIP database archive committed to the repository
 *
 * Format: MAGIC (8) | salt (16) | IV (12) | tag (16) | ciphertext
 *
 * The secret is a 256-bit random key encoded in unpadded base64url (43 characters), as
 * generateSecret() creates. Only this format is accepted, so that a guessable secret cannot be
 * used; the ciphertext is public, and HKDF does not slow down an offline brute-force attack.
 *
 * The AES-256-GCM key is derived from the decoded secret with HKDF-SHA256, using the random salt
 * and DOMAIN_LABEL and the context (e.g. the file name) as the info. As the salt differs for each
 * encryption, so does the key. MAGIC, salt and IV are authenticated as the additional data.
 */
final class GeoipCipher
{
    private const MAGIC = "STGEOIP\x01";
    private const CIPHER = 'aes-256-gcm';
    private const KEY_LENGTH = 32;
    private const SALT_LENGTH = 16;
    private const IV_LENGTH = 12;
    private const TAG_LENGTH = 16;
    private const SECRET_LENGTH = 32;

    /**
     * Separates the derived keys from the ones for any other purpose.
     * This is public in the repository, so it does not add any secrecy (it is not a pepper).
     */
    private const DOMAIN_LABEL = 'stat.ink GeoIP database encryption';

    public static function generateSecret(): string
    {
        return self::encodeSecret(random_bytes(self::SECRET_LENGTH));
    }

    public static function encrypt(string $plaintext, string $secret, string $context): string
    {
        $ikm = self::decodeSecret($secret);
        $salt = random_bytes(self::SALT_LENGTH);
        $iv = random_bytes(self::IV_LENGTH);
        $header = self::MAGIC . $salt . $iv;

        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            self::deriveKey($ikm, $context, $salt),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $header,
            self::TAG_LENGTH,
        );
        if ($ciphertext === false) {
            throw new RuntimeException('Failed to encrypt the data');
        }

        return $header . $tag . $ciphertext;
    }

    public static function decrypt(string $data, string $secret, string $context): string
    {
        $ikm = self::decodeSecret($secret);

        $headerLength = strlen(self::MAGIC) + self::SALT_LENGTH + self::IV_LENGTH;
        if (strlen($data) < $headerLength + self::TAG_LENGTH) {
            throw new RuntimeException('The data is too short');
        }

        if (!str_starts_with($data, self::MAGIC)) {
            throw new RuntimeException('The data is not in the supported format');
        }

        $header = substr($data, 0, $headerLength);
        $salt = substr($header, strlen(self::MAGIC), self::SALT_LENGTH);
        $iv = substr($header, strlen(self::MAGIC) + self::SALT_LENGTH, self::IV_LENGTH);
        $tag = substr($data, $headerLength, self::TAG_LENGTH);
        $ciphertext = substr($data, $headerLength + self::TAG_LENGTH);

        $plaintext = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            self::deriveKey($ikm, $context, $salt),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $header,
        );
        if ($plaintext === false) {
            throw new RuntimeException('Failed to decrypt the data (wrong secret or corrupted data)');
        }

        return $plaintext;
    }

    private static function encodeSecret(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    private static function decodeSecret(string $secret): string
    {
        $binary = preg_match('/\A[A-Za-z0-9_-]{43}\z/', $secret)
            ? base64_decode(strtr($secret, '-_', '+/'), true)
            : false;

        // Reject the non-canonical encodings too, so that each key has only one representation
        if (
            $binary === false ||
            strlen($binary) !== self::SECRET_LENGTH ||
            self::encodeSecret($binary) !== $secret
        ) {
            throw new InvalidArgumentException(
                'The secret must be a 256-bit key in unpadded base64url (./yii secret/geoip)',
            );
        }

        return $binary;
    }

    private static function deriveKey(string $ikm, string $context, string $salt): string
    {
        return hash_hkdf('sha256', $ikm, self::KEY_LENGTH, self::DOMAIN_LABEL . "\0" . $context, $salt);
    }
}
