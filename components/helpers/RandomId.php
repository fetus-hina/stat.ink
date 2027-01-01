<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use Random\Randomizer;

final class RandomId
{
    private function __construct()
    {
    }

    /**
     * Returns random lowercase hex digits, such as a prefix that keeps the element IDs of a page apart
     *
     * @param positive-int $length
     */
    public static function hex(int $length = 8): string
    {
        return new Randomizer()->getBytesFromString('0123456789abcdef', $length);
    }
}
