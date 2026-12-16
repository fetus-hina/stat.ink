<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\InjectTo;
use app\models\StatWeaponVsWeapon;
use app\models\query\StatWeaponVsWeaponQuery;

/**
 * Implements what gii does not generate for StatWeaponVsWeapon
 */
#[InjectTo([StatWeaponVsWeapon::class])]
trait StatWeaponVsWeaponTrait
{
    #[Override]
    public static function find(): StatWeaponVsWeaponQuery
    {
        return new StatWeaponVsWeaponQuery(static::class);
    }
}
