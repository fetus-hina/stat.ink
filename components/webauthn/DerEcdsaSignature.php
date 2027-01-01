<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\webauthn;

use Cose\Algorithm\Signature\Signature;
use Cose\Key\Key;
use NoDiscard;
use Override;

use function intdiv;
use function ltrim;
use function ord;
use function str_pad;
use function strlen;
use function substr;

use const STR_PAD_LEFT;

/**
 * A fully-specified ECDSA algorithm (RFC 9864) that takes the DER signatures of WebAuthn
 *
 * The authenticators give the ECDSA signatures in DER, and cose-lib verifies them
 * raw (r || s). web-auth/webauthn-lib 5.3 converts them only for ES256, ES384 and
 * ES512, not for their fully-specified counterparts; 5.4 will (web-auth/webauthn-framework#951).
 * A signature already raw is passed as it is, so these classes can go once 5.4 is installed.
 */
abstract readonly class DerEcdsaSignature implements Signature
{
    /**
     * @param int $length the length of the raw signature (r || s), in bytes
     */
    final protected function __construct(
        private Signature $algorithm,
        private int $length,
    ) {
    }

    #[Override]
    public function sign(string $data, Key $key): string
    {
        return $this->algorithm->sign($data, $key);
    }

    #[Override]
    #[NoDiscard('the result is the outcome of the check')]
    public function verify(string $data, Key $key, string $signature): bool
    {
        if (strlen($signature) !== $this->length) {
            $signature = self::toRaw($signature, $this->length);
            if ($signature === null) {
                return false;
            }
        }

        return $this->algorithm->verify($data, $key, $signature);
    }

    /**
     * Converts a DER signature (SEQUENCE { INTEGER r, INTEGER s }, RFC 3279) into r || s
     *
     * @param int $length the length of r || s, in bytes
     * @return string|null null if the signature is malformed, or an integer is longer than half the length
     */
    public static function toRaw(string $der, int $length): ?string
    {
        $offset = 0;
        $sequence = self::readTlv($der, $offset, 0x30);
        if ($sequence === null || $offset !== strlen($der)) {
            return null;
        }

        $offset = 0;
        $r = self::readTlv($sequence, $offset, 0x02);
        $s = self::readTlv($sequence, $offset, 0x02);
        if ($r === null || $s === null || $offset !== strlen($sequence)) {
            return null;
        }

        $half = intdiv($length, 2);
        $r = ltrim($r, "\0");
        $s = ltrim($s, "\0");
        if (strlen($r) > $half || strlen($s) > $half) {
            return null;
        }

        return str_pad($r, $half, "\0", STR_PAD_LEFT) . str_pad($s, $half, "\0", STR_PAD_LEFT);
    }

    /**
     * Reads the value of a DER element of the tag at the offset, and moves the offset past it
     *
     * The length is in the short form, or in the long form of one byte (up to 255),
     * which is enough for the ECDSA signatures of P-521.
     */
    private static function readTlv(string $der, int &$offset, int $tag): ?string
    {
        if (strlen($der) < $offset + 2 || ord($der[$offset]) !== $tag) {
            return null;
        }

        $length = ord($der[$offset + 1]);
        $offset += 2;
        if ($length === 0x81) {
            if (strlen($der) < $offset + 1) {
                return null;
            }
            $length = ord($der[$offset]);
            $offset += 1;
        } elseif ($length > 0x7f) {
            return null;
        }

        if (strlen($der) < $offset + $length) {
            return null;
        }

        $value = substr($der, $offset, $length);
        $offset += $length;
        return $value;
    }
}
