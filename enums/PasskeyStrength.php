<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

use Yii;

/**
 * How strong a passkey is shown to be in the list of the user's passkeys
 *
 * This is advice for the user, not a policy: a passkey is never refused for its
 * strength, as that could leave its owner with no way to sign in.
 */
enum PasskeyStrength
{
    case Secure;
    case ReplacementRecommended;
    case ReplacementRequired;

    /**
     * Returns the strength of a passkey by its key (user_passkey.algorithm_id and user_passkey.key_bits)
     *
     * A key this server does not know, or cannot verify (ML-DSA without OpenSSL 3.5,
     * an RSA key under 1024 bits), makes a passkey that cannot be used to sign in.
     */
    public static function ofKey(int $algorithm, ?int $keyBits): self
    {
        $alg = CoseAlgorithm::tryFrom($algorithm);
        return $alg !== null && $alg->canVerify($keyBits)
            ? $alg->strength($keyBits)
            : self::ReplacementRequired;
    }

    public function label(): string
    {
        return match ($this) {
            self::Secure => Yii::t('app-passkey', 'Secure'),
            self::ReplacementRecommended => Yii::t('app-passkey', 'Replacement recommended'),
            self::ReplacementRequired => Yii::t('app-passkey', 'Replacement required'),
        };
    }

    /**
     * Returns the contextual class of a Bootstrap 3 label
     */
    public function labelClass(): string
    {
        return match ($this) {
            self::Secure => 'label-success',
            self::ReplacementRecommended => 'label-warning',
            self::ReplacementRequired => 'label-danger',
        };
    }
}
