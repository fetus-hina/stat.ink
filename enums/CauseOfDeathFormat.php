<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

/**
 * The format parameter of /api/v2/cause-of-death
 */
enum CauseOfDeathFormat: string
{
    case Default = '';
    case Reduced = 'reduced';
    case Ikalog = 'ikalog';
}
