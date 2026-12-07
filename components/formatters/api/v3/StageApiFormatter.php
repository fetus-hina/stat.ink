<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use app\models\Map3;

final class StageApiFormatter
{
    /**
     * @return ($model is null ? null : array<string, mixed>)
     */
    public static function toJson(?Map3 $model, bool $fullTranslate = false): ?array
    {
        if ($model === null) {
            return null;
        }

        return [
            'key' => $model->key,
            'aliases' => AliasApiFormatter::allToJson($model->map3Aliases, $fullTranslate),
            'name' => NameApiFormatter::toJson($model->name, 'app-map3', $fullTranslate),
            'short_name' => NameApiFormatter::toJson($model->short_name, 'app-map3', $fullTranslate),
            'area' => $model->area,
            'release_at' => DateTimeApiFormatter::toJson($model->release_at),
        ];
    }
}
