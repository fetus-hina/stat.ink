<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

/**
 * What a passkey challenge is issued for; the values are stored in passkey_challenge.purpose
 */
enum PasskeyPurpose: string
{
    case Login = 'login';
    case Reauth = 'reauth';
    case Register = 'register';
    case Signup = 'signup';
}
