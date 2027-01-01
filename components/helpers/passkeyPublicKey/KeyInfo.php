<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\passkeyPublicKey;

use app\enums\CoseAlgorithm;

/**
 * The algorithm of a public key of a passkey, and the size of the key
 *
 * @see \app\components\helpers\PasskeyPublicKey::inspect()
 */
final readonly class KeyInfo
{
    /**
     * @param int|null $keyBits the size of the modulus for RSA, and that of the curve for the elliptic curves;
     *     null for ML-DSA, whose algorithm names its parameter set
     */
    public function __construct(
        public CoseAlgorithm $algorithm,
        public ?int $keyBits,
    ) {
    }
}
