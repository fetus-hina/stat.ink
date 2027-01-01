<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

/**
 * The view of the battle and job lists; the values are those of the "v" query parameter and of the
 * battle-list and work-list cookies
 */
enum ListView: string
{
    case Simple = 'simple';
    case Standard = 'standard';
}
