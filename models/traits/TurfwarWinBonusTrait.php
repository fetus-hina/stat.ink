<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\CustomQuery;
use app\attributes\InjectTo;
use app\models\TurfwarWinBonus;
use app\models\query\TurfwarWinBonusQuery;

/**
 * Implements what gii does not generate for TurfwarWinBonus
 */
#[InjectTo([TurfwarWinBonus::class])]
#[CustomQuery(TurfwarWinBonusQuery::class)]
trait TurfwarWinBonusTrait
{
}
