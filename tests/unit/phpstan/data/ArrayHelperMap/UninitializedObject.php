<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\ArrayHelperMap;

/**
 * A typed property without a default, which array_column() skips while it is uninitialized
 */
final class UninitializedObject
{
    public string $key;
    public string $name = '';
    public int $id = 1;
}
