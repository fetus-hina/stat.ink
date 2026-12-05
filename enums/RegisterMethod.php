<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

/**
 * The way to register a user; the values are those of the method parameter of /user/register
 */
enum RegisterMethod: string
{
    case Passkey = 'passkey';
    case Password = 'password';
}
