<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\webauthn;

use Cose\Algorithm\Signature\FullySpecified\ESP512 as Algorithm;
use Override;

/**
 * ESP512 (ECDSA using the P-521 curve and SHA-512), taking the DER signatures of WebAuthn
 */
final readonly class Esp512 extends DerEcdsaSignature
{
    public static function create(): self
    {
        return new self(Algorithm::create(), 132);
    }

    #[Override]
    public static function identifier(): int
    {
        return Algorithm::ID;
    }
}
