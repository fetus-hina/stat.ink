<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\stage\month;

use app\models\Map;

/**
 * How many times a stage was in rotation for a rule in a month
 */
final readonly class MapCount
{
    public function __construct(
        public Map $map,
        public int $count,
    ) {
    }
}
