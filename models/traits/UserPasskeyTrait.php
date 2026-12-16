<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\User;
use app\models\UserPasskey;
use yii\db\ActiveQuery;

/**
 * Gives the passkeys of the users
 *
 * @property-read UserPasskey[] $userPasskeys
 */
#[InjectTo([User::class])]
trait UserPasskeyTrait
{
    /**
     * @return ActiveQuery<UserPasskey>
     */
    public function getUserPasskeys(): ActiveQuery
    {
        return $this->hasMany(UserPasskey::class, ['user_id' => 'user_id'])
            ->via('userPasskeyUser');
    }

    /**
     * Whether deleting one of the passkeys still leaves a way to sign in
     *
     * The last passkey cannot be deleted while the password is disabled.
     */
    public function canDeletePasskey(): bool
    {
        return $this->hasPassword() || (int)$this->getUserPasskeys()->count() > 1;
    }
}
