<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use app\models\SplashtagTitle3;

final class SplashtagTitleApiFormatter
{
    public static function toJson(?SplashtagTitle3 $model): ?string
    {
        if ($model === null) {
            return null;
        }

        return $model->name;
    }
}
