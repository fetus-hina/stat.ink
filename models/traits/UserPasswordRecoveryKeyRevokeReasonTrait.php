<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\UserPasswordRecoveryKeyRevokeReason;

/**
 * Implements what gii does not generate for UserPasswordRecoveryKeyRevokeReason
 */
#[InjectTo([UserPasswordRecoveryKeyRevokeReason::class])]
trait UserPasswordRecoveryKeyRevokeReasonTrait
{
    public const int REASON_USER_REQUEST = 1;

    public const int REASON_PASSWORD_CHANGED = 2;

    public const int REASON_SET_REGENERATED = 3;
}
