<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

/**
 * The size of a dialog; the values are the Bootstrap classes of the modal
 */
enum DialogSize: string
{
    case Small = 'modal-sm';
    case Medium = '';
    case Large = 'modal-lg';
}
