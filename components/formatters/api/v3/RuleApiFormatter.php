<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use app\models\Rule3;

final class RuleApiFormatter
{
    /**
     * @return ($model is null ? null : array<string, mixed>)
     */
    public static function toJson(?Rule3 $model, bool $fullTranslate = false): ?array
    {
        if ($model === null) {
            return null;
        }

        return [
            'key' => $model->key,
            'aliases' => AliasApiFormatter::allToJson($model->rule3Aliases, $fullTranslate),
            'name' => NameApiFormatter::toJson($model->name, 'app-rule3', $fullTranslate),
            'short_name' => NameApiFormatter::toJson($model->short_name, 'app-rule3', $fullTranslate),
        ];
    }
}
