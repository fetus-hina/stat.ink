<?php

declare(strict_types=1);

namespace tests\enums;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\enums\CoseAlgorithm;
use app\enums\PasskeyStrength;

use function array_map;
use function array_unique;
use function count;

/**
 * Tests how strong a passkey is shown to be, by its algorithm
 */
final class PasskeyStrengthTest extends Unit
{
    #[DataProvider('secureKeyProvider')]
    public function testEveryKeyThisServerAcceptsIsSecureForNow(CoseAlgorithm $algorithm, ?int $keyBits): void
    {
        if (!$algorithm->isSupported()) {
            $this->markTestSkipped("{$algorithm->name} needs OpenSSL 3.5");
        }

        $this->assertSame(PasskeyStrength::Secure, PasskeyStrength::ofKey($algorithm->value, $keyBits));
    }

    /**
     * @return array<string, array{CoseAlgorithm, ?int}>
     */
    public static function secureKeyProvider(): array
    {
        return [
            'ML-DSA-87' => [CoseAlgorithm::MLDSA87, null],
            'ML-DSA-65' => [CoseAlgorithm::MLDSA65, null],
            'ML-DSA-44' => [CoseAlgorithm::MLDSA44, null],
            'ESP512' => [CoseAlgorithm::ESP512, 521],
            'ES512' => [CoseAlgorithm::ES512, 521],
            'Ed448' => [CoseAlgorithm::Ed448, 448],
            'ESP384' => [CoseAlgorithm::ESP384, 384],
            'ES384' => [CoseAlgorithm::ES384, 384],
            'RS256, 4096 bits' => [CoseAlgorithm::RS256, 4096],
            'RS256, 2048 bits' => [CoseAlgorithm::RS256, 2048],
            'EdDSA' => [CoseAlgorithm::EdDSA, 256],
            'Ed25519' => [CoseAlgorithm::Ed25519, 256],
            'ES256' => [CoseAlgorithm::ES256, 256],
            'ESP256' => [CoseAlgorithm::ESP256, 256],
        ];
    }

    #[DataProvider('weakKeyProvider')]
    public function testAKeyTooWeakOrUnknownMustBeReplaced(int $algorithm, ?int $keyBits): void
    {
        $this->assertSame(PasskeyStrength::ReplacementRequired, PasskeyStrength::ofKey($algorithm, $keyBits));
    }

    /**
     * @return array<string, array{int, ?int}>
     */
    public static function weakKeyProvider(): array
    {
        return [
            // ES256K, which this server does not verify
            'unknown algorithm' => [-47, 256],
            // Registered with lbuchs/webauthn: still verified, but shorter than RFC 8230 allows
            'RS256, 1024 bits' => [CoseAlgorithm::RS256->value, 1024],
            'RS256, 2047 bits' => [CoseAlgorithm::RS256->value, 2047],
            // Not verified at all: too short to be trusted with a sign-in
            'RS256, 768 bits' => [CoseAlgorithm::RS256->value, 768],
            'RS256, unknown size' => [CoseAlgorithm::RS256->value, null],
        ];
    }

    public function testEachStrengthLooksDifferent(): void
    {
        $cases = PasskeyStrength::cases();
        $labels = array_map(static fn (PasskeyStrength $s): string => $s->label(), $cases);
        $classes = array_map(static fn (PasskeyStrength $s): string => $s->labelClass(), $cases);

        $this->assertCount(count($cases), array_unique($labels));
        $this->assertCount(count($cases), array_unique($classes));
    }

    public function testTheLabelClassFollowsTheUrgency(): void
    {
        $this->assertSame('label-success', PasskeyStrength::Secure->labelClass());
        $this->assertSame('label-warning', PasskeyStrength::ReplacementRecommended->labelClass());
        $this->assertSame('label-danger', PasskeyStrength::ReplacementRequired->labelClass());
    }

    public function testAnAlgorithmThisServerCannotVerifyMustBeReplaced(): void
    {
        foreach (CoseAlgorithm::cases() as $alg) {
            if (!$alg->isSupported()) {
                $this->assertSame(PasskeyStrength::ReplacementRequired, PasskeyStrength::ofKey($alg->value, null));
                return;
            }
        }

        $this->markTestSkipped('This server verifies every algorithm');
    }
}
