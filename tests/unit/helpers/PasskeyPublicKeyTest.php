<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use InvalidArgumentException;
use app\components\helpers\PasskeyPublicKey;
use app\enums\CoseAlgorithm;

use function array_filter;
use function bin2hex;
use function hex2bin;
use function openssl_pkey_get_details;
use function openssl_pkey_get_private;
use function openssl_pkey_get_public;
use function openssl_pkey_new;
use function shell_exec;
use function sprintf;
use function str_pad;
use function str_repeat;

use const OPENSSL_KEYTYPE_EC;
use const STR_PAD_LEFT;

/**
 * Tests the conversion between the PEM public keys and the COSE keys, and the checks of the COSE keys
 */
final class PasskeyPublicKeyTest extends Unit
{
    /**
     * @dataProvider pemProvider
     */
    public function testFromPem(string $pem, CoseAlgorithm $algorithm, int $keyBits, string $coseKeyHex): void
    {
        $result = PasskeyPublicKey::fromPem($pem);
        $this->assertSame($algorithm, $result['algorithm']);
        $this->assertSame($keyBits, $result['keyBits']);
        $this->assertSame($coseKeyHex, bin2hex($result['coseKey']));
    }

    /**
     * @return array<string, array{string, CoseAlgorithm, int, string}>
     */
    public static function pemProvider(): array
    {
        return [
            // {1: 2 (EC2), 3: -7 (ES256), -1: 1 (P-256), -2: x, -3: y}
            'ECDSA P-256' => [
                <<<'PEM'
                -----BEGIN PUBLIC KEY-----
                MFkwEwYHKoZIzj0CAQYIKoZIzj0DAQcDQgAEjJe9W373C8ID2hJHdO8I9J3DGUif
                570+6kDwsKzhuseTJZUOO34GxwgTgJeqZ0xr8/7H8514b/n7P8rYKx0pqw==
                -----END PUBLIC KEY-----
                PEM,
                CoseAlgorithm::ES256,
                256,
                'a5010203262001215820' .
                    '8c97bd5b7ef70bc203da124774ef08f49dc319489fe7bd3eea40f0b0ace1bac7' .
                    '225820' .
                    '9325950e3b7e06c708138097aa674c6bf3fec7f39d786ff9fb3fcad82b1d29ab',
            ],
            // A coordinate with a leading zero byte must keep its 32 bytes
            'ECDSA P-256, x with a leading zero' => [
                <<<'PEM'
                -----BEGIN PUBLIC KEY-----
                MFkwEwYHKoZIzj0CAQYIKoZIzj0DAQcDQgAEABe8DsK6wxYK3uv/rj1Ug+9F1//s
                ragnWjenLvtD9R2Lv6EG6W4vKxBBblvitALAmTRW5DJiGQxu4d5IENMP+g==
                -----END PUBLIC KEY-----
                PEM,
                CoseAlgorithm::ES256,
                256,
                'a5010203262001215820' .
                    '0017bc0ec2bac3160adeebffae3d5483ef45d7ffecada8275a37a72efb43f51d' .
                    '225820' .
                    '8bbfa106e96e2f2b10416e5be2b402c0993456e43262190c6ee1de4810d30ffa',
            ],
            // {1: 1 (OKP), 3: -8 (EdDSA), -1: 6 (Ed25519), -2: x}
            'Ed25519' => [
                <<<'PEM'
                -----BEGIN PUBLIC KEY-----
                MCowBQYDK2VwAyEAQz4na19qwBGpsw0gA0t8UJdDK6/SuH2OytaLMg31UHQ=
                -----END PUBLIC KEY-----
                PEM,
                CoseAlgorithm::EdDSA,
                256,
                'a4010103272006215820' .
                    '433e276b5f6ac011a9b30d20034b7c5097432bafd2b87d8ecad68b320df55074',
            ],
            // {1: 3 (RSA), 3: -257 (RS256), -1: n, -2: e}
            'RSA' => [
                <<<'PEM'
                -----BEGIN PUBLIC KEY-----
                MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQDPl4/uDbAR6cPY4etDcnokSPZN
                IxOxd+pdiaLEKX3919IMV1uDirhCyKAXF3juHTSgIZnKAsJJvnzA+dmvdo82Z04H
                YZbiQfC/hDJR8rlfkGjI8yXi4OuM9OuIgViLYw3fzHi4v3VFKtkxccUvX6ep/nHW
                akDzpsvFNdPp6g/KPQIDAQAB
                -----END PUBLIC KEY-----
                PEM,
                CoseAlgorithm::RS256,
                1024,
                'a40103033901002058' . '80' .
                    'cf978fee0db011e9c3d8e1eb43727a2448f64d2313b177ea5d89a2c4297dfdd7' .
                    'd20c575b838ab842c8a0171778ee1d34a02199ca02c249be7cc0f9d9af768f36' .
                    '674e076196e241f0bf843251f2b95f9068c8f325e2e0eb8cf4eb8881588b630d' .
                    'dfcc78b8bf75452ad93171c52f5fa7a9fe71d66a40f3a6cbc535d3e9ea0fca3d' .
                    '2143010001',
            ],
        ];
    }

    /**
     * The PEM keys lbuchs/webauthn stored come back as they were, to the byte
     *
     * @dataProvider pemProvider
     */
    public function testToPemGivesBackTheStoredKey(
        string $pem,
        CoseAlgorithm $algorithm,
        int $keyBits,
        string $coseKeyHex,
    ): void {
        $this->assertSame($pem . "\n", PasskeyPublicKey::toPem((string)hex2bin($coseKeyHex)));
    }

    /**
     * The keys lbuchs/webauthn could not store are written as OpenSSL writes them
     *
     * @dataProvider newEcKeyProvider
     */
    public function testToPemWritesANewEcKey(string $curveName, string $alg, string $crv, int $length): void
    {
        $private = openssl_pkey_new([
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name' => $curveName,
        ]);
        $this->assertNotFalse($private);
        $details = openssl_pkey_get_details($private);
        $this->assertIsArray($details);

        // {1: 2 (EC2), 3: alg, -1: crv, -2: x, -3: y}
        $coseKey = (string)hex2bin(
            'a5010203' . $alg . '20' . $crv .
                '21' . self::bstr($length) . bin2hex(str_pad($details['ec']['x'], $length, "\0", STR_PAD_LEFT)) .
                '22' . self::bstr($length) . bin2hex(str_pad($details['ec']['y'], $length, "\0", STR_PAD_LEFT)),
        );
        $this->assertSame($details['key'], PasskeyPublicKey::toPem($coseKey));
    }

    /**
     * @return array<string, array{string, string, string, int}>
     */
    public static function newEcKeyProvider(): array
    {
        return [
            'ES384' => ['secp384r1', '3822', '02', 48],
            'ES512' => ['secp521r1', '3823', '03', 66],
            'ESP256' => ['prime256v1', '28', '01', 32],
            'ESP384' => ['secp384r1', '3832', '02', 48],
            'ESP512' => ['secp521r1', '3833', '03', 66],
        ];
    }

    public function testToPemWritesAnEd448Key(): void
    {
        $private = openssl_pkey_get_private((string)shell_exec('openssl genpkey -algorithm ED448 2>/dev/null'));
        $this->assertNotFalse($private, 'The openssl command must make an Ed448 key');
        $details = openssl_pkey_get_details($private);
        $this->assertIsArray($details);

        // {1: 1 (OKP), 3: -53, -1: 7 (Ed448), -2: x}
        $coseKey = (string)hex2bin('a40101033834200721' . '5839' . bin2hex($details['ed448']['pub_key']));
        $this->assertSame($details['key'], PasskeyPublicKey::toPem($coseKey));
    }

    public function testToPemWritesAnMlDsaKey(): void
    {
        if (!CoseAlgorithm::MLDSA65->isSupported()) {
            $this->markTestSkipped('ML-DSA needs OpenSSL 3.5');
        }

        $pem = PasskeyPublicKey::toPem((string)hex2bin(self::akp('3830', 1952)));
        $key = openssl_pkey_get_public($pem);
        $this->assertNotFalse($key);
        $details = openssl_pkey_get_details($key);
        $this->assertIsArray($details);
        $this->assertSame($pem, $details['key']);
    }

    public function testToPemRejectsAMalformedKey(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PasskeyPublicKey::toPem((string)hex2bin('a10102'));
    }

    /**
     * @dataProvider validCoseKeyProvider
     */
    public function testInspect(CoseAlgorithm $algorithm, ?int $keyBits, string $hex): void
    {
        $this->assertSame(
            [
                'algorithm' => $algorithm,
                'keyBits' => $keyBits,
            ],
            PasskeyPublicKey::inspect((string)hex2bin($hex)),
        );
    }

    /**
     * @return array<string, array{CoseAlgorithm, ?int, string}>
     */
    public static function validCoseKeyProvider(): array
    {
        return [
            // {1: 2 (EC2), 3: alg, -1: crv, -2: x, -3: y}; the size of the curve
            'ES256' => [CoseAlgorithm::ES256, 256, self::ec2('26', '01', 32)],
            'ES384' => [CoseAlgorithm::ES384, 384, self::ec2('3822', '02', 48)],
            'ES512' => [CoseAlgorithm::ES512, 521, self::ec2('3823', '03', 66)],
            'ESP256' => [CoseAlgorithm::ESP256, 256, self::ec2('28', '01', 32)],
            'ESP384' => [CoseAlgorithm::ESP384, 384, self::ec2('3832', '02', 48)],
            'ESP512' => [CoseAlgorithm::ESP512, 521, self::ec2('3833', '03', 66)],
            // {1: 1 (OKP), 3: -19, -1: 6 (Ed25519), -2: x}
            'Ed25519' => [CoseAlgorithm::Ed25519, 256, 'a4010103322006215820' . str_repeat('11', 32)],
            // {1: 1 (OKP), 3: -53, -1: 7 (Ed448), -2: x}
            'Ed448' => [CoseAlgorithm::Ed448, 448, 'a40101033834200721' . '5839' . str_repeat('11', 57)],
            // {1: 1 (OKP), 3: -8, -1: 6 (Ed25519), -2: x}
            'EdDSA' => [CoseAlgorithm::EdDSA, 256, 'a4010103272006215820' . str_repeat('11', 32)],
            // {1: 3 (RSA), 3: -257, -1: n, -2: e}; the size of the modulus
            'RS256, 2048 bits' => [CoseAlgorithm::RS256, 2048, self::rsa(256)],
            'RS256, 3072 bits' => [CoseAlgorithm::RS256, 3072, self::rsa(384)],
            'RS256, 4096 bits' => [CoseAlgorithm::RS256, 4096, self::rsa(512)],
            'RS256, 2048 bits after a zero byte' => [
                CoseAlgorithm::RS256,
                2048,
                'a4010303390100' . '20' . self::bstr(257) . '00' . str_repeat('ff', 256) . '2143010001',
            ],
            'RS256, 2049 bits' => [
                CoseAlgorithm::RS256,
                2049,
                'a4010303390100' . '20' . self::bstr(257) . '01' . str_repeat('00', 255) . '01' . '2143010001',
            ],
            // A key in indefinite-length CBOR, which CTAP2 does not send but the library accepts
            'ES256 in an indefinite-length map' => [
                CoseAlgorithm::ES256,
                256,
                'bf010203262001215820' . str_repeat('11', 32) . '225820' . str_repeat('22', 32) . 'ff',
            ],
            'ES256 with an indefinite-length coordinate' => [
                CoseAlgorithm::ES256,
                256,
                'a5010203262001' . '215f5810' . str_repeat('11', 16) . '5810' . str_repeat('11', 16) . 'ff' .
                    '225820' . str_repeat('22', 32),
            ],
            // {1: 7 (AKP), 3: alg, -1: pub}; no size in bits, the algorithm names the parameter set
            'ML-DSA-44' => [CoseAlgorithm::MLDSA44, null, self::akp('382f', 1312)],
            'ML-DSA-65' => [CoseAlgorithm::MLDSA65, null, self::akp('3830', 1952)],
            'ML-DSA-87' => [CoseAlgorithm::MLDSA87, null, self::akp('3831', 2592)],
        ];
    }

    /**
     * @dataProvider convertedKeyProvider
     */
    public function testInspectAgreesWithTheConvertedKeys(
        string $pem,
        CoseAlgorithm $algorithm,
        int $keyBits,
        string $coseKeyHex,
    ): void {
        $this->assertSame(
            [
                'algorithm' => $algorithm,
                'keyBits' => $keyBits,
            ],
            PasskeyPublicKey::inspect((string)hex2bin($coseKeyHex)),
        );
    }

    /**
     * The keys of pemProvider() but the RSA one, which is short (1024 bits) to keep the fixture small
     *
     * @return array<string, array{string, CoseAlgorithm, int, string}>
     */
    public static function convertedKeyProvider(): array
    {
        return array_filter(
            self::pemProvider(),
            static fn (array $case): bool => $case[1] !== CoseAlgorithm::RS256,
        );
    }

    /**
     * @dataProvider invalidCoseKeyProvider
     */
    public function testInspectRejectsInvalidKeys(string $hex): void
    {
        $this->expectException(InvalidArgumentException::class);
        PasskeyPublicKey::inspect((string)hex2bin($hex));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidCoseKeyProvider(): array
    {
        return [
            'empty' => [''],
            'not a map' => ['01'],
            'no algorithm' => ['a10102'],
            // -37: PS256, which is not offered
            'unknown algorithm' => ['a201030338' . '24'],
            'algorithm of another type' => ['a2010203' . '6145'],
            'extra bytes' => ['a2010203' . '26' . '00'],
            // The key must fit the algorithm
            'ES256 with another key type' => ['a5010103262001215820' . str_repeat('11', 32) . '225820' . str_repeat('22', 32)],
            'ES256 on P-384' => [self::ec2('26', '02', 48)],
            'ES384 on P-256' => [self::ec2('3822', '01', 32)],
            'ES256 with a short coordinate' => [self::ec2('26', '01', 31)],
            'ES256 without y' => ['a4010203262001215820' . str_repeat('11', 32)],
            // Ed448 is accepted only under its fully-specified identifier
            'EdDSA on Ed448' => ['a4010103272007215839' . str_repeat('11', 57)],
            'Ed25519 on Ed448' => ['a4010103322007215839' . str_repeat('11', 57)],
            'ESP256 on P-384' => [self::ec2('28', '02', 48)],
            'Ed448 on Ed25519' => ['a40101033834200621' . '5820' . str_repeat('11', 32)],
            'ESP384 on P-256' => [self::ec2('3832', '01', 32)],
            'ESP512 on P-384' => [self::ec2('3833', '02', 48)],
            'EdDSA with a short key' => ['a401010327200621581f' . str_repeat('11', 31)],
            'RS256, 1024 bits' => [self::rsa(128)],
            'RS256, 2047 bits' => ['a4010303390100' . '20' . self::bstr(256) . '7f' . str_repeat('ff', 255) . '2143010001'],
            // The keys web-auth/cose-lib refuses to verify with (RFC 8017 section 3.1, RFC 8230 section 6.1)
            'RS256 with e = 1' => ['a4010303390100' . '20' . self::bstr(256) . str_repeat('ff', 256) . '214101'],
            'RS256 with an even e' => ['a4010303390100' . '20' . self::bstr(256) . str_repeat('ff', 256) . '2143010000'],
            'RS256 with an even modulus' => [
                'a4010303390100' . '20' . self::bstr(256) . str_repeat('ff', 255) . 'fe' . '2143010001',
            ],
            'RS256, over 16384 bits' => [self::rsa(2049)],
            'RS256 without e' => ['a30103033901002059' . '0100' . str_repeat('ff', 256)],
            'ML-DSA-65 with the length of ML-DSA-44' => [self::akp('3830', 1312)],
            'ML-DSA-65 with a short key' => [self::akp('3830', 4)],
        ];
    }

    /**
     * @dataProvider invalidPemProvider
     */
    public function testFromPemRejectsUnsupportedKeys(string $pem): void
    {
        $this->expectException(InvalidArgumentException::class);
        PasskeyPublicKey::fromPem($pem);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidPemProvider(): array
    {
        return [
            'empty' => [''],
            'not a key' => ["-----BEGIN PUBLIC KEY-----\nAAAA\n-----END PUBLIC KEY-----\n"],
            // lbuchs/webauthn accepted only P-256 for ECDSA
            'ECDSA P-384' => [
                <<<'PEM'
                -----BEGIN PUBLIC KEY-----
                MHYwEAYHKoZIzj0CAQYFK4EEACIDYgAEsuHv4JhFH9V+w1YrBykBvvpqCGRNuu7Z
                hweoz2Kbf5Et8feHPU49E08ObdZ6YMpXS2o6IrCpJR6y+bHD2QVHlAIOVPWAvg7c
                CLhdtvP5uyc4a8LFRXGzVj1xNogBpYOG
                -----END PUBLIC KEY-----
                PEM,
            ],
        ];
    }

    /**
     * @param string $alg the CBOR encoding of the algorithm
     * @param string $crv the CBOR encoding of the curve
     */
    private static function ec2(string $alg, string $crv, int $length): string
    {
        return 'a5010203' . $alg . '20' . $crv .
            '21' . self::bstr($length) . str_repeat('11', $length) .
            '22' . self::bstr($length) . str_repeat('22', $length);
    }

    private static function rsa(int $bytes): string
    {
        return 'a4010303390100' . '20' . self::bstr($bytes) . str_repeat('ff', $bytes) . '2143010001';
    }

    /**
     * @param string $alg the CBOR encoding of the algorithm
     */
    private static function akp(string $alg, int $length): string
    {
        return 'a3010703' . $alg . '20' . self::bstr($length) . str_repeat('00', $length);
    }

    /**
     * The CBOR header of a byte string of the length
     */
    private static function bstr(int $length): string
    {
        return match (true) {
            $length < 24 => sprintf('%02x', 0x40 + $length),
            $length < 256 => sprintf('58%02x', $length),
            default => sprintf('59%04x', $length),
        };
    }
}
