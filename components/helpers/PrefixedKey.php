<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use function str_starts_with;
use function strlen;
use function substr;

/**
 * A key of a filter whose prefix tells what it is a key of, such as "@shooter" for a weapon type
 */
final class PrefixedKey
{
    private function __construct()
    {
    }

    /**
     * Splits the value into the first of the prefixes that it starts with and the key after it
     *
     * The prefix is '' and the key is the value itself when it starts with none of them.
     *
     * @return array{string, string}
     */
    public static function split(string $value, string ...$prefixes): array
    {
        foreach ($prefixes as $prefix) {
            if ($prefix !== '' && str_starts_with($value, $prefix)) {
                return [$prefix, substr($value, strlen($prefix))];
            }
        }

        return ['', $value];
    }
}
