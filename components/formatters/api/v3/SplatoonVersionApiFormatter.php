<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use app\models\SplatoonVersion3;

final class SplatoonVersionApiFormatter
{
    /**
     * @return ($model is null ? null : array<string, mixed>)
     */
    public static function toJson(?SplatoonVersion3 $model, bool $fullTranslate = false): ?array
    {
        if ($model === null) {
            return null;
        }

        return [
            'tag' => $model->tag,
            'name' => NameApiFormatter::toJson($model->name, 'app-version3', $fullTranslate),
            'release_at' => DateTimeApiFormatter::toJson($model->release_at),
        ];
    }
}
