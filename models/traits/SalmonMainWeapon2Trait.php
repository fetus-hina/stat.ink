<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\InjectTo;
use app\models\SalmonMainWeapon2;
use app\models\query\SalmonMainWeapon2Query;

/**
 * Implements what gii does not generate for SalmonMainWeapon2
 */
#[InjectTo([SalmonMainWeapon2::class])]
trait SalmonMainWeapon2Trait
{
    #[Override]
    public static function find(): SalmonMainWeapon2Query
    {
        return new SalmonMainWeapon2Query(static::class);
    }
}
