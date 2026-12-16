<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\InjectTo;
use app\models\StatWeapon2Result;
use app\models\query\StatWeapon2ResultQuery;

/**
 * Implements what gii does not generate for StatWeapon2Result
 */
#[InjectTo([StatWeapon2Result::class])]
trait StatWeapon2ResultTrait
{
    #[Override]
    public static function find(): StatWeapon2ResultQuery
    {
        return new StatWeapon2ResultQuery(static::class);
    }
}
