<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use RuntimeException;

use function base64_encode;
use function hash;
use function preg_last_error_msg;
use function preg_replace;
use function rtrim;
use function trim;

/**
 * The text of a capture environment, as the environment table keeps it
 */
final class EnvironmentText
{
    /**
     * Returns the text with its line breaks unified to LF and its surrounding blanks removed,
     * or null when nothing is left
     *
     * @throws RuntimeException when the regular expression fails
     */
    public static function normalize(string $text): ?string
    {
        $text = trim(
            preg_replace('/\x0d\x0a|\x0d|\x0a/', "\n", $text)
                ?? throw new RuntimeException(preg_last_error_msg()),
        );

        return $text === '' ? null : $text;
    }

    /**
     * Returns the key of the text: its SHA-256 in base64 without padding (43 characters)
     */
    public static function hash(string $text): string
    {
        return rtrim(base64_encode(hash('sha256', $text, true)), '=');
    }

    private function __construct()
    {
    }
}
