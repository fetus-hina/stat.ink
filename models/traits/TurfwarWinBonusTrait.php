<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\InjectTo;
use app\models\TurfwarWinBonus;
use app\models\query\TurfwarWinBonusQuery;

/**
 * Implements what gii does not generate for TurfwarWinBonus
 */
#[InjectTo([TurfwarWinBonus::class])]
trait TurfwarWinBonusTrait
{
    #[Override]
    public static function find(): TurfwarWinBonusQuery
    {
        return new TurfwarWinBonusQuery(static::class);
    }
}
