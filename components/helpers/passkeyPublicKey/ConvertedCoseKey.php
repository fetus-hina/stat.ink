<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\passkeyPublicKey;

use app\enums\CoseAlgorithm;

/**
 * A COSE key converted from a PEM public key that lbuchs/webauthn stored, with its algorithm and size
 *
 * @see \app\components\helpers\PasskeyPublicKey::fromPem()
 */
final readonly class ConvertedCoseKey
{
    /**
     * @param string $coseKey the COSE_Key in CBOR (binary)
     */
    public function __construct(
        public string $coseKey,
        public CoseAlgorithm $algorithm,
        public int $keyBits,
    ) {
    }
}
