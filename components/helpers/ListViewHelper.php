<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use app\enums\ListView;

use function is_string;
use function str_contains;

/**
 * The view of the battle and job lists, which the "v" query parameter switches
 */
final class ListViewHelper
{
    /**
     * The view to show: the one saved in the cookie, or the default one for the device
     */
    public static function detect(mixed $cookieValue, ?string $userAgent): ListView
    {
        $saved = is_string($cookieValue) ? ListView::tryFrom($cookieValue) : null;
        if ($saved !== null) {
            return $saved;
        }

        $userAgent ??= '';
        foreach (['iPhone', 'iPod', 'Android', 'Windows Phone'] as $mobile) {
            if (str_contains($userAgent, $mobile)) {
                return ListView::Simple;
            }
        }

        return ListView::Standard;
    }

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
