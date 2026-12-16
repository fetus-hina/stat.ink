<?php

declare(strict_types=1);

namespace tests\webauthn;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Cose\Algorithm\Signature\Signature;
use Cose\Key\Ec2Key;
use app\components\webauthn\DerEcdsaSignature;
use app\components\webauthn\Esp256;
use app\components\webauthn\Esp384;
use app\components\webauthn\Esp512;

use function bin2hex;
use function hex2bin;
use function openssl_pkey_get_details;
use function openssl_pkey_new;
use function openssl_sign;
use function str_pad;
use function str_repeat;

use const OPENSSL_ALGO_SHA256;
use const OPENSSL_ALGO_SHA384;
use const OPENSSL_ALGO_SHA512;
use const OPENSSL_KEYTYPE_EC;
use const STR_PAD_LEFT;

/**
 * Tests the fully-specified ECDSA algorithms that take the DER signatures of WebAuthn
 */
final class DerEcdsaSignatureTest extends Unit
{
    /**
     * @param class-string<Signature> $class
     */
    #[DataProvider('algorithmProvider')]
    public function testIdentifierIsTheFullySpecifiedOne(string $class, int $identifier): void
    {
        $this->assertSame($identifier, $class::identifier());
    }

    /**
     * @param class-string<Esp256|Esp384|Esp512> $class
     */
    #[DataProvider('algorithmProvider')]
    public function testVerifiesADerSignature(
        string $class,
        int $identifier,
        string $curveName,
        int $crv,
        int $length,
        int $digest,
    ): void {
        [$key, $signature] = self::sign($curveName, $crv, $length, $identifier, $digest);

        $algorithm = $class::create();
        $this->assertTrue($algorithm->verify('data', $key, $signature));
        $this->assertFalse($algorithm->verify('tampered', $key, $signature));
        $this->assertFalse($algorithm->verify('data', $key, 'not a signature'));
    }

    /**
     * @return array<string, array{class-string<Esp256|Esp384|Esp512>, int, string, int, int, int}>
     */
    public static function algorithmProvider(): array
    {
        return [
            'ESP256' => [Esp256::class, -9, 'prime256v1', Ec2Key::CURVE_P256, 32, OPENSSL_ALGO_SHA256],
            'ESP384' => [Esp384::class, -51, 'secp384r1', Ec2Key::CURVE_P384, 48, OPENSSL_ALGO_SHA384],
            'ESP512' => [Esp512::class, -52, 'secp521r1', Ec2Key::CURVE_P521, 66, OPENSSL_ALGO_SHA512],
        ];
    }

    /**
     * @return array{Ec2Key, string}
     */
    private static function sign(string $curveName, int $crv, int $length, int $identifier, int $digest): array
    {
        $private = openssl_pkey_new([
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name' => $curveName,
        ]);
        self::assertNotFalse($private);
        $details = openssl_pkey_get_details($private);
        self::assertIsArray($details);
        // A DER signature, as the authenticators give it
        self::assertTrue(openssl_sign('data', $signature, $private, $digest));
        self::assertIsString($signature);

        $key = Ec2Key::create([
            1 => 2, // kty: EC2
            3 => $identifier,
            -1 => $crv,
            -2 => str_pad($details['ec']['x'], $length, "\0", STR_PAD_LEFT),
            -3 => str_pad($details['ec']['y'], $length, "\0", STR_PAD_LEFT),
        ]);

        return [$key, $signature];
    }

    #[DataProvider('derProvider')]
    public function testToRaw(?string $expectedHex, string $derHex, int $length): void
    {
        $raw = DerEcdsaSignature::toRaw((string)hex2bin($derHex), $length);
        $this->assertSame($expectedHex, $raw === null ? null : bin2hex($raw));
    }

    /**
     * @return array<string, array{?string, string, int}>
     */
    public static function derProvider(): array
    {
        return [
            // SEQUENCE { INTEGER r, INTEGER s }; each is padded to half the length
            'short integers' => ['00010002', '3006020101020102', 4],
            // A leading zero byte keeps an integer with the high bit set positive
            'positive integers with the high bit set' => ['00ff00fe', '3008020200ff020200fe', 4],
            // The long form of the length, as a P-521 signature needs
            'long form' => [
                str_repeat('01', 66) . str_repeat('02', 66),
                '308188' . '0242' . str_repeat('01', 66) . '0242' . str_repeat('02', 66),
                132,
            ],
            'an integer too long' => [null, '3008' . '0203010001' . '020102', 4],
            'not a sequence' => [null, '3106020101020102', 4],
            'a length that does not match' => [null, '3007020101020102', 4],
            'extra bytes' => [null, '300602010102010200', 4],
            'not an integer' => [null, '3006040101020102', 4],
            'empty' => [null, '', 4],
        ];
    }
}
