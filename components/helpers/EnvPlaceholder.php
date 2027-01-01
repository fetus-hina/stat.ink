<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use RuntimeException;

use function getenv;
use function preg_last_error_msg;
use function preg_replace_callback;
use function sprintf;

/**
 * Placeholders of environment variables in a text, such as the URLs of the GeoIP databases
 */
final class EnvPlaceholder
{
    /**
     * Replaces [NAME] (or %5BNAME%5D, URL-encoded) with the value of the environment variable NAME
     *
     * @throws RuntimeException when the variable is not defined
     */
    public static function expand(string $text): string
    {
        return preg_replace_callback(
            '/(?:\[|%5[bB])([0-9A-Z_]+)(?:\]|%5[dD])/',
            static function (array $match): string {
                $value = getenv($match[1]);
                return $value !== false
                    ? $value
                    : throw new RuntimeException(sprintf('The environment variable `%s` is not defined.', $match[1]));
            },
            $text,
        ) ?? throw new RuntimeException(preg_last_error_msg());
    }
}
