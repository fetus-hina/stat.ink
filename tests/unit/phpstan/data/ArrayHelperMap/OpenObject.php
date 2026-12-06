<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\ArrayHelperMap;

/**
 * A class that is not final, whose subclass may redeclare the property without a default
 */
class OpenObject
{
    public string $key = '';
    public int $id = 1;

    public function __construct(
        public readonly string $name = '',
    ) {
    }
}
