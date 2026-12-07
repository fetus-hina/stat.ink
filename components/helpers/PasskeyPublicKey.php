<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use CBOR\ByteStringObject;
use CBOR\CBORObject;
use CBOR\Decoder;
use CBOR\IndefiniteLengthByteStringObject;
use CBOR\IndefiniteLengthMapObject;
use CBOR\MapObject;
use CBOR\NegativeIntegerObject;
use CBOR\Normalizable;
use CBOR\UnsignedIntegerObject;
use Cose\Key\AkpKey;
use Cose\Key\Ec2Key;
use Cose\Key\Key;
use Cose\Key\OkpKey;
use Cose\Key\RsaKey;
use Cose\Key\RsaKeyValidator;
use InvalidArgumentException;
use Throwable;
use Webauthn\StringStream;
use app\enums\CoseAlgorithm;

use function is_array;
use function is_string;
use function openssl_pkey_get_details;
use function openssl_pkey_get_public;
use function rtrim;
use function str_pad;
use function strlen;

use const OPENSSL_KEYTYPE_EC;
use const OPENSSL_KEYTYPE_ED25519;
use const OPENSSL_KEYTYPE_RSA;
use const STR_PAD_LEFT;

/**
 * Converts and inspects the public keys of the passkeys (COSE_Key, RFC 9052)
 */
final class PasskeyPublicKey
{
    // COSE_Key labels and values (RFC 9053, RFC 8230)
    private const int LABEL_KTY = 1;
    private const int LABEL_ALG = 3;
    private const int KTY_OKP = 1;
    private const int KTY_EC2 = 2;
    private const int KTY_RSA = 3;
    private const int KTY_AKP = 7;
    private const int CRV_P256 = 1;
    private const int CRV_P384 = 2;
    private const int CRV_P521 = 3;
    private const int CRV_ED25519 = 6;
    private const int CRV_ED448 = 7;
    private const int LABEL_CRV = -1; // EC2, OKP
    private const int LABEL_X = -2; // EC2, OKP
    private const int LABEL_Y = -3; // EC2
    private const int LABEL_N = -1; // RSA
    private const int LABEL_E = -2; // RSA
    private const int LABEL_PUB = -1; // AKP

    private const int P256_COORDINATE_LENGTH = 32;

    // The size of a key of Ed25519, as it is named (RFC 8032 calls it 256 bits)
    private const int ED25519_KEY_BITS = 256;

    // The size of the curve of Ed448, as it is named
    private const int ED448_KEY_BITS = 448;

    /**
     * Converts a PEM public key that lbuchs/webauthn stored into a COSE key
     *
     * lbuchs/webauthn accepted only ES256 (P-256), EdDSA (Ed25519) and RS256, so the
     * algorithm follows from the type of the key.
     *
     * @return array{coseKey: string, algorithm: CoseAlgorithm, keyBits: int}
     * @throws InvalidArgumentException if the key is not one of them
     */
    public static function fromPem(string $pem): array
    {
        $key = $pem !== '' ? openssl_pkey_get_public($pem) : false;
        $details = $key !== false ? openssl_pkey_get_details($key) : false;
        if (!is_array($details)) {
            throw new InvalidArgumentException('Unable to load the public key');
        }

        return match ($details['type'] ?? null) {
            OPENSSL_KEYTYPE_EC => self::fromEcDetails($details),
            OPENSSL_KEYTYPE_ED25519 => self::fromEd25519Details($details),
            OPENSSL_KEYTYPE_RSA => self::fromRsaDetails($details),
            default => throw new InvalidArgumentException('Unsupported key type'),
        };
    }

    /**
     * Converts a COSE key into a PEM public key (SubjectPublicKeyInfo), as lbuchs/webauthn stored them
     *
     * The PEM keys stay in user_passkey.public_key, in the standard form any library
     * reads, along with the COSE keys web-auth/webauthn-lib reads.
     *
     * @throws InvalidArgumentException if the key is malformed, or of a type that has no PEM form
     */
    public static function toPem(string $coseKey): string
    {
        try {
            $stream = new StringStream($coseKey);
            $object = Decoder::create()->decode($stream);
            $stream->close();
            $data = $object instanceof Normalizable ? $object->normalize() : null;
            if (!is_array($data)) {
                throw new InvalidArgumentException('Malformed COSE key');
            }

            $key = Key::createFromData($data);
            $pem = match (true) {
                $key instanceof AkpKey, $key instanceof Ec2Key, $key instanceof OkpKey => $key->asPEM(),
                $key instanceof RsaKey => $key->asPem(),
                default => throw new InvalidArgumentException('Unsupported key type'),
            };
        } catch (Throwable $e) {
            throw new InvalidArgumentException('Unable to convert the COSE key into PEM', 0, $e);
        }

        // As OpenSSL writes it; cose-lib leaves the last newline out of some types
        return rtrim($pem, "\n") . "\n";
    }

    /**
     * Returns the algorithm of a COSE key and its size, after checking that the key fits the algorithm
     *
     * The key must have the type, the curve and the size the algorithm needs:
     * an authenticator may otherwise register a key (e.g., Ed448 under EdDSA, or
     * a 1024-bit RSA key) that no signature of it can be verified with.
     *
     * The size is that of the modulus for RSA, and that of the curve for the
     * elliptic curves. ML-DSA has none: the algorithm names its parameter set.
     *
     * @return array{algorithm: CoseAlgorithm, keyBits: int|null}
     * @throws InvalidArgumentException if the key is malformed, its algorithm is not one we offer, or it does not fit
     */
    public static function inspect(string $coseKey): array
    {
        try {
            $stream = new StringStream($coseKey);
            $object = Decoder::create()->decode($stream);
            $isEof = $stream->isEOF();
            $stream->close();
        } catch (Throwable $e) {
            throw new InvalidArgumentException('Malformed COSE key', 0, $e);
        }

        if ($object instanceof IndefiniteLengthMapObject) {
            $object = self::definiteMap($object);
        }

        if (!$isEof || !$object instanceof MapObject) {
            throw new InvalidArgumentException('Malformed COSE key');
        }

        $alg = self::intOf($object, self::LABEL_ALG);
        $algorithm = $alg !== null ? CoseAlgorithm::tryFrom($alg) : null;
        if ($algorithm === null) {
            throw new InvalidArgumentException('Unsupported algorithm');
        }

        // false: the key does not fit the algorithm
        $keyBits = match ($algorithm) {
            CoseAlgorithm::ES256, CoseAlgorithm::ESP256 => self::isEc2Key($object, self::CRV_P256, 32) ? 256 : false,
            CoseAlgorithm::ES384, CoseAlgorithm::ESP384 => self::isEc2Key($object, self::CRV_P384, 48) ? 384 : false,
            CoseAlgorithm::ES512, CoseAlgorithm::ESP512 => self::isEc2Key($object, self::CRV_P521, 66) ? 521 : false,
            // Only Ed25519: Ed448 is accepted under its own identifier, which cose-lib verifies
            CoseAlgorithm::EdDSA, CoseAlgorithm::Ed25519 => self::isOkpKey($object, self::CRV_ED25519, 32)
                ? self::ED25519_KEY_BITS
                : false,
            CoseAlgorithm::Ed448 => self::isOkpKey($object, self::CRV_ED448, 57) ? self::ED448_KEY_BITS : false,
            CoseAlgorithm::RS256 => self::rsaKeyBits($object) ?? false,
            // FIPS 204, table 2
            CoseAlgorithm::MLDSA44 => self::isAkpKey($object, 1312) ? null : false,
            CoseAlgorithm::MLDSA65 => self::isAkpKey($object, 1952) ? null : false,
            CoseAlgorithm::MLDSA87 => self::isAkpKey($object, 2592) ? null : false,
        };
        if ($keyBits === false) {
            throw new InvalidArgumentException('The key does not fit the algorithm');
        }

        return [
            'algorithm' => $algorithm,
            'keyBits' => $keyBits,
        ];
    }

    private static function isEc2Key(MapObject $key, int $crv, int $coordinateLength): bool
    {
        return self::intOf($key, self::LABEL_KTY) === self::KTY_EC2 &&
            self::intOf($key, self::LABEL_CRV) === $crv &&
            strlen(self::bytesOf($key, self::LABEL_X) ?? '') === $coordinateLength &&
            strlen(self::bytesOf($key, self::LABEL_Y) ?? '') === $coordinateLength;
    }

    private static function isOkpKey(MapObject $key, int $crv, int $length): bool
    {
        return self::intOf($key, self::LABEL_KTY) === self::KTY_OKP &&
            self::intOf($key, self::LABEL_CRV) === $crv &&
            strlen(self::bytesOf($key, self::LABEL_X) ?? '') === $length;
    }

    /**
     * Returns the size of the modulus of an RSA key, or null if a new passkey may not have the key
     *
     * The key must pass the checks web-auth/cose-lib runs before each verification
     * (RFC 8017 section 3.1, and the size bounds), or no signature of it could be verified.
     */
    private static function rsaKeyBits(MapObject $key): ?int
    {
        if (self::intOf($key, self::LABEL_KTY) !== self::KTY_RSA) {
            return null;
        }

        try {
            $rsaKey = self::rsaKey(self::bytesOf($key, self::LABEL_N) ?? '', self::bytesOf($key, self::LABEL_E) ?? '');
            RsaKeyValidator::create(minimumModulusLength: CoseAlgorithm::RSA_MIN_MODULUS_BITS)->check($rsaKey);
        } catch (InvalidArgumentException) {
            return null;
        }

        return RsaKeyValidator::modulusLength($rsaKey);
    }

    /**
     * @throws InvalidArgumentException if the modulus or the exponent is empty or zero
     */
    private static function rsaKey(string $n, string $e): RsaKey
    {
        return RsaKey::create([
            self::LABEL_KTY => self::KTY_RSA,
            self::LABEL_N => $n,
            self::LABEL_E => $e,
        ]);
    }

    /**
     * Rewrites a map in indefinite-length CBOR into a definite one; bytesOf() reads both kinds of byte strings
     *
     * CTAP2 sends the keys in canonical CBOR, but web-auth/webauthn-lib accepts them
     * in indefinite-length CBOR too, so this server does not refuse them.
     */
    private static function definiteMap(IndefiniteLengthMapObject $map): MapObject
    {
        $result = MapObject::create();
        foreach ($map as $item) {
            $result->add($item->getKey(), $item->getValue());
        }

        return $result;
    }

    private static function isAkpKey(MapObject $key, int $length): bool
    {
        return self::intOf($key, self::LABEL_KTY) === self::KTY_AKP &&
            strlen(self::bytesOf($key, self::LABEL_PUB) ?? '') === $length;
    }

    /**
     * The integers come out as numeric strings; the CBOR type is checked so that a text string is not taken
     */
    private static function intOf(MapObject $map, int $label): ?int
    {
        $value = $map->has($label) ? $map->get($label) : null;
        return $value instanceof NegativeIntegerObject || $value instanceof UnsignedIntegerObject
            ? (int)$value->getValue()
            : null;
    }

    private static function bytesOf(MapObject $map, int $label): ?string
    {
        $value = $map->has($label) ? $map->get($label) : null;
        return $value instanceof ByteStringObject || $value instanceof IndefiniteLengthByteStringObject
            ? $value->getValue()
            : null;
    }

    /**
     * @param array<mixed> $details
     * @return array{coseKey: string, algorithm: CoseAlgorithm, keyBits: int}
     */
    private static function fromEcDetails(array $details): array
    {
        $ec = $details['ec'] ?? null;
        if (
            !is_array($ec) ||
            ($ec['curve_name'] ?? null) !== 'prime256v1' ||
            !is_string($ec['x'] ?? null) ||
            !is_string($ec['y'] ?? null)
        ) {
            throw new InvalidArgumentException('Unsupported elliptic curve');
        }

        return self::build(CoseAlgorithm::ES256, 256, [
            self::LABEL_KTY => self::int(self::KTY_EC2),
            self::LABEL_ALG => self::int(CoseAlgorithm::ES256->value),
            -1 => self::int(self::CRV_P256),
            // OpenSSL drops the leading zero bytes of the coordinates
            -2 => ByteStringObject::create(str_pad($ec['x'], self::P256_COORDINATE_LENGTH, "\0", STR_PAD_LEFT)),
            -3 => ByteStringObject::create(str_pad($ec['y'], self::P256_COORDINATE_LENGTH, "\0", STR_PAD_LEFT)),
        ]);
    }

    /**
     * @param array<mixed> $details
     * @return array{coseKey: string, algorithm: CoseAlgorithm, keyBits: int}
     */
    private static function fromEd25519Details(array $details): array
    {
        $ed = $details['ed25519'] ?? null;
        if (!is_array($ed) || !is_string($ed['pub_key'] ?? null)) {
            throw new InvalidArgumentException('Malformed Ed25519 key');
        }

        return self::build(CoseAlgorithm::EdDSA, self::ED25519_KEY_BITS, [
            self::LABEL_KTY => self::int(self::KTY_OKP),
            self::LABEL_ALG => self::int(CoseAlgorithm::EdDSA->value),
            -1 => self::int(self::CRV_ED25519),
            -2 => ByteStringObject::create($ed['pub_key']),
        ]);
    }

    /**
     * @param array<mixed> $details
     * @return array{coseKey: string, algorithm: CoseAlgorithm, keyBits: int}
     */
    private static function fromRsaDetails(array $details): array
    {
        $rsa = $details['rsa'] ?? null;
        if (!is_array($rsa) || !is_string($rsa['n'] ?? null) || !is_string($rsa['e'] ?? null)) {
            throw new InvalidArgumentException('Malformed RSA key');
        }

        return self::build(CoseAlgorithm::RS256, RsaKeyValidator::modulusLength(self::rsaKey($rsa['n'], $rsa['e'])), [
            self::LABEL_KTY => self::int(self::KTY_RSA),
            self::LABEL_ALG => self::int(CoseAlgorithm::RS256->value),
            -1 => ByteStringObject::create($rsa['n']),
            -2 => ByteStringObject::create($rsa['e']),
        ]);
    }

    /**
     * @param array<int, CBORObject> $entries
     * @return array{coseKey: string, algorithm: CoseAlgorithm, keyBits: int}
     */
    private static function build(CoseAlgorithm $algorithm, int $keyBits, array $entries): array
    {
        $map = MapObject::create();
        foreach ($entries as $label => $value) {
            $map->add(self::int($label), $value);
        }

        return [
            'coseKey' => (string)$map,
            'algorithm' => $algorithm,
            'keyBits' => $keyBits,
        ];
    }

    private static function int(int $value): CBORObject
    {
        return $value >= 0
            ? UnsignedIntegerObject::create($value)
            : NegativeIntegerObject::create($value);
    }
}
