<?php

declare(strict_types=1);

namespace tests\enums;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Cose\Key\RsaKey;
use app\enums\CoseAlgorithm;

use function array_filter;
use function array_values;
use function count;
use function openssl_pkey_get_details;
use function openssl_pkey_new;
use function openssl_sign;

use const OPENSSL_ALGO_SHA256;
use const OPENSSL_KEYTYPE_RSA;

/**
 * Tests the order in which the passkey algorithms are offered, and their implementations
 */
final class CoseAlgorithmTest extends Unit
{
    public function testPreferenceOrderOffersTheStrongerAlgorithmsFirst(): void
    {
        $this->assertSame(
            [
                // Post-quantum
                CoseAlgorithm::MLDSA87,
                CoseAlgorithm::MLDSA65,
                CoseAlgorithm::MLDSA44,
                // Larger elliptic curves, the fully-specified identifier (RFC 9864) after the other
                CoseAlgorithm::ES512,
                CoseAlgorithm::ESP512,
                CoseAlgorithm::Ed448,
                CoseAlgorithm::ES384,
                CoseAlgorithm::ESP384,
                // RSA, before the 256-bit elliptic curves
                CoseAlgorithm::RS256,
                // The 256-bit elliptic curves
                CoseAlgorithm::EdDSA,
                CoseAlgorithm::Ed25519,
                CoseAlgorithm::ES256,
                CoseAlgorithm::ESP256,
            ],
            CoseAlgorithm::preferenceOrder(),
        );
    }

    public function testPreferenceOrderListsEveryCaseOnce(): void
    {
        $order = CoseAlgorithm::preferenceOrder();
        $this->assertCount(count(CoseAlgorithm::cases()), $order);
        foreach (CoseAlgorithm::cases() as $case) {
            $this->assertContains($case, $order);
        }
    }

    public function testSupportedKeepsThePreferenceOrder(): void
    {
        $this->assertSame(
            array_values(array_filter(
                CoseAlgorithm::preferenceOrder(),
                static fn (CoseAlgorithm $alg): bool => $alg->isSupported(),
            )),
            CoseAlgorithm::supported(),
        );
    }

    public function testTheClassicAlgorithmsAreAlwaysSupported(): void
    {
        $algorithms = [
            CoseAlgorithm::ESP512,
            CoseAlgorithm::ES512,
            CoseAlgorithm::ESP384,
            CoseAlgorithm::ES384,
            CoseAlgorithm::EdDSA,
            CoseAlgorithm::Ed25519,
            CoseAlgorithm::ES256,
            CoseAlgorithm::ESP256,
            CoseAlgorithm::RS256,
        ];
        foreach ($algorithms as $alg) {
            $this->assertTrue($alg->isSupported(), $alg->name);
        }
    }

    public function testImplementationMatchesTheIdentifier(): void
    {
        foreach (CoseAlgorithm::supported() as $alg) {
            $this->assertSame($alg->value, $alg->createImplementation()::identifier(), $alg->name);
        }
    }

    /**
     * The passkeys registered with lbuchs/webauthn must keep working, even with a short RSA key
     */
    public function testRs256VerifiesAShortKeyRegisteredBefore(): void
    {
        $private = openssl_pkey_new([
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'private_key_bits' => 1024,
        ]);
        $this->assertNotFalse($private);
        $details = openssl_pkey_get_details($private);
        $this->assertIsArray($details);
        $this->assertTrue(openssl_sign('data', $signature, $private, OPENSSL_ALGO_SHA256));
        $this->assertIsString($signature);

        $key = RsaKey::create([
            1 => 3, // kty: RSA
            3 => -257, // alg: RS256
            -1 => $details['rsa']['n'],
            -2 => $details['rsa']['e'],
        ]);
        $this->assertTrue(CoseAlgorithm::RS256->createImplementation()->verify('data', $key, $signature));
    }

    #[DataProvider('verifiableKeyProvider')]
    public function testCanVerify(bool $expected, CoseAlgorithm $algorithm, ?int $keyBits): void
    {
        $this->assertSame($expected, $algorithm->canVerify($keyBits));
    }

    /**
     * @return array<string, array{bool, CoseAlgorithm, int|null}>
     */
    public static function verifiableKeyProvider(): array
    {
        return [
            'ES256' => [true, CoseAlgorithm::ES256, 256],
            'RS256, 2048 bits' => [true, CoseAlgorithm::RS256, 2048],
            // Registered with lbuchs/webauthn
            'RS256, 1024 bits' => [true, CoseAlgorithm::RS256, 1024],
            'RS256, 1023 bits' => [false, CoseAlgorithm::RS256, 1023],
            'RS256, 768 bits' => [false, CoseAlgorithm::RS256, 768],
            'RS256, unknown size' => [false, CoseAlgorithm::RS256, null],
        ];
    }
}
