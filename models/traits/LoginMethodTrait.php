<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\LoginMethod;

/**
 * Implements what gii does not generate for LoginMethod
 */
#[InjectTo([LoginMethod::class])]
trait LoginMethodTrait
{
    public const int METHOD_PASSWORD = 1;

    public const int METHOD_COOKIE = 2;

    public const int METHOD_TWITTER = 3;

    public const int METHOD_PASSKEY = 4;

    public const int METHOD_GOOGLE = 5;

    public const int METHOD_DISCORD = 6;
}
