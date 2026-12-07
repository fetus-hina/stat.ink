<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use app\components\helpers\TypeHelper;
use yii\db\ActiveRecord;
use yii\helpers\Url;

use function vsprintf;

final class ImageApiFormatter
{
    public static function toJson(?ActiveRecord $model): ?string
    {
        $filename = $model?->getAttribute('filename');
        return $filename === null
            ? null
            : Url::to(
                vsprintf('@imageurl/%s', [
                    TypeHelper::string($filename),
                ]),
                true,
            );
    }
}
