<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\ArrayHelperGetValue;

use ArrayAccess;

/**
 * @implements ArrayAccess<string, int>
 */
abstract class Bag implements ArrayAccess
{
}
