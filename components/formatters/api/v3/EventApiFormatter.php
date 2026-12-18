<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use app\models\Event3;

final class EventApiFormatter
{
    /**
     * @return ($model is null ? null : array<string, mixed>)
     */
    public static function toJson(?Event3 $model, bool $fullTranslate): ?array
    {
        if ($model === null) {
            return null;
        }

        return [
            'name' => NameApiFormatter::toJson($model->name, 'db/event3', $fullTranslate),
        ];
    }
}
