<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire;

/**
 * The key and the translated name of a sub weapon, a special weapon, a weapon type, a category or a stage
 */
final readonly class KeyName
{
    public function __construct(
        public string $key,
        public string $name,
    ) {
    }
}
