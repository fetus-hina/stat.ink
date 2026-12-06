<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use InvalidArgumentException;
use LogicException;
use ReflectionClassConstant;
use ReflectionMethod;
use RuntimeException;
use app\components\helpers\GeoipCipher;

use function base64_decode;
use function hash_hkdf;
use function openssl_decrypt;
use function random_bytes;
use function str_repeat;
use function strlen;
use function strtr;
use function substr;
use function substr_replace;

use const OPENSSL_RAW_DATA;

final class GeoipCipherTest extends Unit
{
    private const string SECRET = 'O3AbjqYVYCnP3SexD2xPV3hmLbNuIoAZlgNqhbRgz4E';
    private const string CONTEXT = 'GeoLite2-City.tar.xz';

    /**
     * @dataProvider providePlaintext
     */
    public function testRoundTrip(string $plaintext): void
    {
        $encrypted = GeoipCipher::encrypt($plaintext, self::SECRET, self::CONTEXT);

        $this->assertSame($plaintext, GeoipCipher::decrypt($encrypted, self::SECRET, self::CONTEXT));
    }

    /**
     * @return array<string, array{string}>
     */
    public function providePlaintext(): array
    {
        return [
            'empty' => [''],
            'text' => ['Hello, stat.ink!'],
            'binary' => [random_bytes(100000)],
        ];
    }

    /**
     * Pins the format, so that a change in it is noticed: AES-256-GCM with the key derived by
     * HKDF-SHA256 from the decoded secret
     */
    public function testFormatIsAes256GcmWithHkdfSha256(): void
    {
        $encrypted = GeoipCipher::encrypt('Hello, stat.ink!', self::SECRET, self::CONTEXT);

        $this->assertSame("STGEOIP\x01", substr($encrypted, 0, 8));
        $salt = substr($encrypted, 8, 16);
        $iv = substr($encrypted, 24, 12);
        $tag = substr($encrypted, 36, 16);
        $key = hash_hkdf(
            'sha256',
            base64_decode(strtr(self::SECRET, '-_', '+/'), true),
            32,
            "stat.ink GeoIP database encryption\0" . self::CONTEXT,
            $salt,
        );

        $this->assertSame(
            'Hello, stat.ink!',
            openssl_decrypt(
                substr($encrypted, 52),
                'aes-256-gcm',
                $key,
                OPENSSL_RAW_DATA,
                $iv,
                $tag,
                substr($encrypted, 0, 36),
            ),
        );
    }

    /**
     * The key and IV lengths fixed in the format must be the ones OpenSSL uses for the cipher
     */
    public function testCipherParametersMatchOpenSsl(): void
    {
        $cipher = (new ReflectionClassConstant(GeoipCipher::class, 'CIPHER'))->getValue();
        $method = new ReflectionMethod(GeoipCipher::class, 'assertCipherParameters');

        $this->assertNull($method->invoke(null, $cipher));
    }

    /**
     * @dataProvider provideMismatchedCipher
     */
    public function testCipherParameterMismatchIsLogicError(string $cipher, string $message): void
    {
        $method = new ReflectionMethod(GeoipCipher::class, 'assertCipherParameters');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage($message);
        $method->invoke(null, $cipher);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public function provideMismatchedCipher(): array
    {
        return [
            'key length differs' => [
                'aes-128-gcm',
                'GeoipCipher uses a 32-byte key for aes-128-gcm, but OpenSSL expects 16 bytes',
            ],
            'IV length differs' => [
                'aes-256-cbc',
                'GeoipCipher uses a 12-byte IV for aes-256-cbc, but OpenSSL expects 16 bytes',
            ],
            'unknown cipher' => [
                'no-such-cipher',
                'OpenSSL does not support no-such-cipher',
            ],
        ];
    }

    public function testEncryptIsRandomized(): void
    {
        $plaintext = str_repeat('A', 1000);
        $a = GeoipCipher::encrypt($plaintext, self::SECRET, self::CONTEXT);
        $b = GeoipCipher::encrypt($plaintext, self::SECRET, self::CONTEXT);

        $this->assertNotSame($a, $b);
        $this->assertStringNotContainsString($plaintext, $a);
    }

    public function testDecryptFailsWithWrongSecret(): void
    {
        $encrypted = GeoipCipher::encrypt('data', self::SECRET, self::CONTEXT);

        $this->expectException(RuntimeException::class);
        GeoipCipher::decrypt($encrypted, 'P' . substr(self::SECRET, 1), self::CONTEXT);
    }

    public function testDecryptFailsWithWrongContext(): void
    {
        $encrypted = GeoipCipher::encrypt('data', self::SECRET, self::CONTEXT);

        $this->expectException(RuntimeException::class);
        GeoipCipher::decrypt($encrypted, self::SECRET, 'GeoLite2-Country.tar.xz');
    }

    /**
     * @dataProvider provideTamperOffset
     */
    public function testDecryptFailsWhenTampered(int $offset): void
    {
        $encrypted = GeoipCipher::encrypt('some database content', self::SECRET, self::CONTEXT);
        $offset = $offset < 0 ? strlen($encrypted) + $offset : $offset;
        $tampered = substr_replace($encrypted, $encrypted[$offset] ^ "\x01", $offset, 1);

        $this->expectException(RuntimeException::class);
        GeoipCipher::decrypt($tampered, self::SECRET, self::CONTEXT);
    }

    /**
     * @return array<string, array{int}>
     */
    public function provideTamperOffset(): array
    {
        return [
            'magic' => [0],
            'salt' => [10],
            'iv' => [30],
            'tag' => [40],
            'ciphertext' => [-1],
        ];
    }

    public function testDecryptFailsWhenTruncated(): void
    {
        $encrypted = GeoipCipher::encrypt('', self::SECRET, self::CONTEXT);

        $this->expectException(RuntimeException::class);
        GeoipCipher::decrypt(substr($encrypted, 0, -1), self::SECRET, self::CONTEXT);
    }

    /**
     * @dataProvider provideInvalidSecret
     */
    public function testInvalidSecretIsRejectedOnEncrypt(string $secret): void
    {
        $this->expectException(InvalidArgumentException::class);
        GeoipCipher::encrypt('data', $secret, self::CONTEXT);
    }

    /**
     * @dataProvider provideInvalidSecret
     */
    public function testInvalidSecretIsRejectedOnDecrypt(string $secret): void
    {
        $encrypted = GeoipCipher::encrypt('data', self::SECRET, self::CONTEXT);

        $this->expectException(InvalidArgumentException::class);
        GeoipCipher::decrypt($encrypted, $secret, self::CONTEXT);
    }

    /**
     * @return array<string, array{string}>
     */
    public function provideInvalidSecret(): array
    {
        return [
            'empty' => [''],
            'too short' => [substr(self::SECRET, 0, -1)],
            'too long' => [self::SECRET . 'A'],
            'standard base64 chars' => ['+' . substr(self::SECRET, 1)],
            'padded' => [self::SECRET . '='],
            'non-canonical last char' => [substr(self::SECRET, 0, -1) . 'F'],
            'human-chosen passphrase' => ['correct horse battery staple!!!!'],
        ];
    }

    public function testGenerateSecret(): void
    {
        $a = GeoipCipher::generateSecret();
        $b = GeoipCipher::generateSecret();

        $this->assertMatchesRegularExpression('/\A[A-Za-z0-9_-]{43}\z/', $a);
        $this->assertNotSame($a, $b);
        $this->assertSame('data', GeoipCipher::decrypt(GeoipCipher::encrypt('data', $a, self::CONTEXT), $a, self::CONTEXT));
    }
}
