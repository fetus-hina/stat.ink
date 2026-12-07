<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use app\models\SalmonUniform3;

final class SalmonUniformApiFormatter
{
    /**
     * @return ($model is null ? null : array<string, mixed>)
     */
    public static function toJson(?SalmonUniform3 $model, bool $fullTranslate = false): ?array
    {
        if ($model === null) {
            return null;
        }

        return [
            'key' => $model->key,
            'aliases' => AliasApiFormatter::allToJson($model->salmonUniform3Aliases, $fullTranslate),
            'name' => NameApiFormatter::toJson($model->name, 'app-salmon-uniform3', $fullTranslate),
        ];
    }
}
