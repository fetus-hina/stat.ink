<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use app\models\Lobby3;

final class LobbyApiFormatter
{
    /**
     * @return ($model is null ? null : array<string, mixed>)
     */
    public static function toJson(?Lobby3 $model, bool $fullTranslate = false): ?array
    {
        if ($model === null) {
            return null;
        }

        return [
            'key' => $model->key,
            'name' => NameApiFormatter::toJson($model->name, 'app-lobby3', $fullTranslate),
        ];
    }
}
