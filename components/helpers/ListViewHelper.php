<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

/**
 * Switching the view of the battle and job lists by the "v" query parameter
 */
final class ListViewHelper
{
    /**
     * The URL params of the list without "v", to redirect to after the view is saved
     *
     * @param array<mixed> $queryParams
     * @return array<mixed>
     */
    public static function redirectParams(string $route, array $queryParams): array
    {
        unset($queryParams['v']);
        $queryParams[0] = $route;
        return $queryParams;
    }
}
