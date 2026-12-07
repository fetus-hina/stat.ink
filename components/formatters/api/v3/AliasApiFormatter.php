<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use app\components\helpers\TypeHelper;
use yii\db\ActiveRecord;

use function array_filter;
use function array_map;
use function array_values;

final class AliasApiFormatter
{
    public static function toJson(?ActiveRecord $model, bool $fullTranslate = false): ?string
    {
        $key = $model?->getAttribute('key');
        return $key === null ? null : TypeHelper::string($key);
    }

    /**
     * @param ActiveRecord[] $models
     * @return list<string>
     */
    public static function allToJson(array $models, bool $fullTranslate = false): array
    {
        return array_values(array_filter(
            array_map(
                static fn (ActiveRecord $model): ?string => self::toJson($model, $fullTranslate),
                $models,
            ),
            static fn (?string $v): bool => $v !== null,
        ));
    }
}
