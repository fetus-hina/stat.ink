<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\webauthn;

use Cose\Algorithm\Signature\FullySpecified\ESP256 as Algorithm;
use Override;

/**
 * ESP256 (ECDSA using the P-256 curve and SHA-256), taking the DER signatures of WebAuthn
 */
final readonly class Esp256 extends DerEcdsaSignature
{
    public static function create(): self
    {
        return new self(Algorithm::create(), 64);
    }

    #[Override]
    public static function identifier(): int
    {
        return Algorithm::ID;
    }
}
