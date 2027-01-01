<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use Uri\WhatWg\Url;

use function basename;

final class UrlHelper
{
    private function __construct()
    {
    }

    /**
     * Returns the last segment of the path of a URL, such as the ID at the end of an advisory URL
     *
     * The URL is parsed as WHATWG URL Standard does. It returns null for an invalid URL (a bare ID
     * included) and for a URL without a segment, such as https://example.com/.
     *
     * @return non-empty-string|null
     */
    public static function lastPathSegment(string $url): ?string
    {
        $path = Url::parse($url)?->getPath();
        if ($path === null || $path === '' || $path === '/') {
            return null;
        }

        $segment = basename($path);
        return $segment !== '' ? $segment : null;
    }
}
