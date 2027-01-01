<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

use Cose\Algorithm\Signature\ECDSA\ES256;
use Cose\Algorithm\Signature\ECDSA\ES384;
use Cose\Algorithm\Signature\ECDSA\ES512;
use Cose\Algorithm\Signature\EdDSA\Ed25519 as EdDSASignature;
use Cose\Algorithm\Signature\FullySpecified\Ed25519 as Ed25519Signature;
use Cose\Algorithm\Signature\FullySpecified\Ed448 as Ed448Signature;
use Cose\Algorithm\Signature\MLDSA\MLDSA;
use Cose\Algorithm\Signature\MLDSA\MLDSA44;
use Cose\Algorithm\Signature\MLDSA\MLDSA65;
use Cose\Algorithm\Signature\MLDSA\MLDSA87;
use Cose\Algorithm\Signature\RSA\RS256;
use Cose\Algorithm\Signature\Signature;
use Cose\Key\RsaKeyValidator;
use app\components\webauthn\Esp256;
use app\components\webauthn\Esp384;
use app\components\webauthn\Esp512;

use function array_filter;
use function array_values;

/**
 * The signature algorithms of the passkeys, by their COSE identifiers
 *
 * The values are sent in pubKeyCredParams, and are the IDs of cose_algorithm
 * (user_passkey.algorithm_id), which holds their names.
 *
 * To add an algorithm, update all of these together:
 *
 * - cose_algorithm must have a row of its value, or saving a passkey of it
 *   fails on the foreign key. The master holds every algorithm of the IANA
 *   "COSE Algorithms" registry as of 2026-12-07; one registered later needs
 *   a migration that inserts it (tests\models\CoseAlgorithmTest checks this).
 * - preferenceOrder(), which must list every case (tests\enums\CoseAlgorithmTest).
 * - isSupported(), if the server may lack what it needs.
 * - createImplementation(); the algorithm manager of WebAuthnHelper is built
 *   from supported(), so it needs no change.
 * - strength(), how strong a key of it is shown to be.
 * - PasskeyPublicKey::inspect(), which checks that a new key fits the
 *   algorithm and returns its size.
 *
 * The last three are match expressions over the cases: `make phpstan` reports
 * the one that misses the new case.
 */
enum CoseAlgorithm: int
{
    case MLDSA87 = -50;
    case MLDSA65 = -49;
    case MLDSA44 = -48;
    case ESP512 = -52;
    case ES512 = -36;
    case Ed448 = -53;
    case ESP384 = -51;
    case ES384 = -35;
    case EdDSA = -8;
    case Ed25519 = -19;
    case ES256 = -7;
    case ESP256 = -9;
    case RS256 = -257;

    /**
     * The shortest RSA modulus a new passkey may have (RFC 8230 section 6.1; also the default of web-auth/cose-lib)
     */
    public const int RSA_MIN_MODULUS_BITS = 2048;

    /**
     * The shortest RSA modulus this server verifies a signature with
     *
     * lbuchs/webauthn registered RSA keys of any size. Those of 1024 bits or more
     * keep working, as refusing them could leave their owners with no way to sign in;
     * a shorter key is too easy to break to be trusted with a sign-in.
     */
    public const int RSA_MIN_VERIFIABLE_MODULUS_BITS = 1024;

    /**
     * Every algorithm, in the order the authenticators are asked to prefer them
     *
     * The stronger ones come first: the authenticator picks the first one it supports.
     * Of the two identifiers of a curve, the polymorphic one comes first: WebAuthn
     * Level 3 (section 5.4) finds the fully-specified ones of RFC 9864 "NOT RECOMMENDED"
     * in pubKeyCredParams, to be used "instead or in addition", as many implementations
     * do not know them. They are offered after, for the authenticators that use only
     * them. Ed448 (-53, about 224 bits of classical security) comes between P-521 and
     * P-384; EdDSA (-8) must be Ed25519 (section 5.8.5).
     * RS256 comes before the 256-bit elliptic curves, which are suspected to be weaker
     * than thought, and need fewer qubits to break. The NSA advisory PP-26-4956
     * (2026-12-01) lists the elliptic curves other than P-384 and P-521, and EdDSA,
     * among the algorithms to check for, but not RSA:
     * https://media.defense.gov/2026/Dec/01/2004039413/-1/-1/0/CSA_Immediate_Actions_Push_Toward_PQC.PDF
     *
     * @return list<self>
     */
    public static function preferenceOrder(): array
    {
        return [
            self::MLDSA87,
            self::MLDSA65,
            self::MLDSA44,
            self::ES512,
            self::ESP512,
            self::Ed448,
            self::ES384,
            self::ESP384,
            self::RS256,
            self::EdDSA,
            self::Ed25519,
            self::ES256,
            self::ESP256,
        ];
    }

    /**
     * The algorithms this server can verify, in the order of preference
     *
     * @return list<self>
     */
    public static function supported(): array
    {
        return array_values(array_filter(
            self::preferenceOrder(),
            static fn (self $alg): bool => $alg->isSupported(),
        ));
    }

    /**
     * Whether this server can verify the signatures of the algorithm
     *
     * ML-DSA needs OpenSSL 3.5 or later, and Ed448 PHP 8.4 or later; the others are
     * always available.
     */
    public function isSupported(): bool
    {
        return match ($this) {
            self::MLDSA87, self::MLDSA65, self::MLDSA44 => MLDSA::isSupported(),
            self::Ed448 => Ed448Signature::isSupported(),
            default => true,
        };
    }

    /**
     * Returns how strong a key of the algorithm is shown to be
     *
     * Every key this server accepts is secure for now. The 256-bit elliptic curves
     * (EdDSA, ES256) and the short RSA keys are the candidates to be marked for
     * replacement as the post-quantum migration goes on: see the NSA advisory cited
     * in preferenceOrder(), which names "RSA 3K" and allows 2K for legacy support.
     *
     * @param int|null $keyBits the size of the key (user_passkey.key_bits)
     */
    public function strength(?int $keyBits): PasskeyStrength
    {
        return match ($this) {
            self::MLDSA87,
            self::MLDSA65,
            self::MLDSA44,
            self::ESP512,
            self::ES512,
            self::Ed448,
            self::ESP384,
            self::ES384,
            self::EdDSA,
            self::Ed25519,
            self::ES256,
            self::ESP256 => PasskeyStrength::Secure,
            // Shorter than RFC 8230 allows: only the passkeys registered with lbuchs/webauthn
            self::RS256 => $keyBits !== null && $keyBits >= self::RSA_MIN_MODULUS_BITS
                ? PasskeyStrength::Secure
                : PasskeyStrength::ReplacementRequired,
        };
    }

    /**
     * Whether this server verifies the signatures of a key of the algorithm
     *
     * @param int|null $keyBits the size of the key (user_passkey.key_bits)
     */
    public function canVerify(?int $keyBits): bool
    {
        return $this->isSupported() && match ($this) {
            self::RS256 => $keyBits !== null && $keyBits >= self::RSA_MIN_VERIFIABLE_MODULUS_BITS,
            default => true,
        };
    }

    public function createImplementation(): Signature
    {
        return match ($this) {
            self::MLDSA87 => MLDSA87::create(),
            self::MLDSA65 => MLDSA65::create(),
            self::MLDSA44 => MLDSA44::create(),
            self::ESP512 => Esp512::create(),
            self::ES512 => ES512::create(),
            self::Ed448 => Ed448Signature::create(),
            self::ESP384 => Esp384::create(),
            self::ES384 => ES384::create(),
            self::EdDSA => EdDSASignature::create(),
            self::Ed25519 => Ed25519Signature::create(),
            self::ES256 => ES256::create(),
            self::ESP256 => Esp256::create(),
            // An explicit validator throws on a key it refuses, instead of a warning
            self::RS256 => RS256::create(RsaKeyValidator::create(
                minimumModulusLength: self::RSA_MIN_VERIFIABLE_MODULUS_BITS,
            )),
        };
    }
}
