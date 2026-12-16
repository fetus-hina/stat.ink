<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use NoDiscard;
use SensitiveParameter;
use app\attributes\InjectTo;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\Password;
use app\components\helpers\TypeHelper;
use app\models\User;
use app\models\UserPasswordRecoveryKey;
use app\models\UserPasswordRecoveryKeyRevokeReason;

/**
 * Verifies, changes and disables the passwords of the users
 */
#[InjectTo([User::class])]
trait UserPasswordTrait
{
    public function hasPassword(): bool
    {
        return $this->password !== null;
    }

    /**
     * Whether the user can sign in without a password, i.e., has at least one passkey
     */
    public function canDisablePassword(): bool
    {
        return $this->hasPassword() && $this->getUserPasskeys()->exists();
    }

    #[NoDiscard('the result is the outcome of the check')]
    public function validatePassword(#[SensitiveParameter] mixed $password): bool
    {
        if ($this->password === null) {
            // Spend the same time as a real verification, so as not to reveal
            // that this user has no password
            (void)Password::verify(TypeHelper::stringOrNull($password) ?? '', Password::dummyHash());
            return false;
        }

        return Password::verify(TypeHelper::stringOrNull($password) ?? '', $this->password);
    }

    public function rehashPasswordIfNeeded(#[SensitiveParameter] string $password): bool
    {
        if ($this->password === null || !Password::needsRehash($this->password)) {
            return false;
        }
        $this->password = Password::hash($password);
        return true;
    }

    public function changePassword(#[SensitiveParameter] string $newPassword): bool
    {
        $this->password = Password::hash($newPassword);
        if (!$this->save()) {
            return false;
        }

        UserPasswordRecoveryKey::updateAll(
            [
                'revoked_at' => DateTimeHelper::isoNow(),
                'revoked_reason' => UserPasswordRecoveryKeyRevokeReason::REASON_PASSWORD_CHANGED,
            ],
            [
                'and',
                ['user_id' => $this->id],
                ['used_at' => null],
                ['revoked_at' => null],
            ],
        );

        return true;
    }

    /**
     * Forgets the password so that the user can sign in with passkeys only
     *
     * The database also enforces that the user still has at least one passkey
     * when the transaction is committed.
     */
    public function disablePassword(): bool
    {
        if (!$this->canDisablePassword()) {
            return false;
        }

        $this->password = null;
        return $this->save(false, ['password']);
    }
}
