<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\ArrayHelperGetValue;

/**
 * @property-read float $magic
 */
final class Holder
{
    public function __construct(
        public Child $child,
        public ?Child $nullableChild,
    ) {
    }

    public function __get(string $name): mixed
    {
        return 1.0;
    }
}
