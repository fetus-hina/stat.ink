<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\ArrayHelperMap;

/**
 * A magic property without __isset(), which array_column() cannot see
 *
 * @property string $key
 */
final class NoIssetObject
{
    public int $id = 1;

    public function __get(string $name): mixed
    {
        return 'k';
    }
}
