<?php

/**
 * @copyright Copyright (C) 2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use function implode;

/**
 * The response headers for the preflight (OPTIONS) requests of the API
 */
final class PreflightHeaders
{
    private const array ALLOWED_HEADERS = [
        'Accept',
        'Authorization',
        'Content-Type',
        'Origin',
        'X-Requested-With',
    ];

    /**
     * @param string[] $allowedMethods
     * @return array<string, string>
     */
    public static function create(array $allowedMethods): array
    {
        $methods = implode(', ', $allowedMethods);
        return [
            'Access-Control-Allow-Headers' => implode(', ', self::ALLOWED_HEADERS),
            'Access-Control-Allow-Methods' => $methods,
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Max-Age' => '86400',
            'Allow' => $methods,
        ];
    }
}
