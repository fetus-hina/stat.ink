<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use RuntimeException;

/**
 * Thrown when a lock could not be acquired because another process holds it
 */
final class CriticalSectionBusyException extends RuntimeException
{
}
