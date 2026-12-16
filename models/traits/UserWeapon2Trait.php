<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\InjectTo;
use app\models\UserWeapon2;
use app\models\query\UserWeapon2Query;

/**
 * Implements what gii does not generate for UserWeapon2
 */
#[InjectTo([UserWeapon2::class])]
trait UserWeapon2Trait
{
    #[Override]
    public static function find(): UserWeapon2Query
    {
        return new UserWeapon2Query(static::class);
    }
}
