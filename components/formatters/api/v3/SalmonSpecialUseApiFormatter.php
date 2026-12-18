<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use app\models\SalmonSpecialUse3;

final class SalmonSpecialUseApiFormatter
{
    /**
     * @param SalmonSpecialUse3[] $models
     * @return array<string, array<string, mixed>|null>|null
     */
    public static function allToJson(array $models, bool $fullTranslate = false): ?array
    {
        $results = [];
        foreach ($models as $model) {
            $results[$model->special->key] = self::toJson($model, $fullTranslate);
        }

        return $results;
    }

    /**
     * @return ($model is null ? null : array<string, mixed>)
     */
    public static function toJson(?SalmonSpecialUse3 $model, bool $fullTranslate = false): ?array
    {
        if ($model === null) {
            return null;
        }

        return [
            'special' => SpecialApiFormatter::toJson($model->special, $fullTranslate),
            'count' => $model->count,
        ];
    }
}
