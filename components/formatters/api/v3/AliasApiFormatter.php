<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use app\components\helpers\TypeHelper;
use yii\base\Model;

use function array_filter;
use function array_map;
use function array_values;

final class AliasApiFormatter
{
    public static function toJson(?Model $model, bool $fullTranslate = false): ?string
    {
        return $model && isset($model->key) ? TypeHelper::string($model->key) : null;
    }

    /**
     * @param Model[] $models
     * @return list<string>
     */
    public static function allToJson(array $models, bool $fullTranslate = false): array
    {
        return array_values(array_filter(
            array_map(
                static fn (Model $model): ?string => self::toJson($model, $fullTranslate),
                $models,
            ),
            static fn (?string $v): bool => $v !== null,
        ));
    }
}
