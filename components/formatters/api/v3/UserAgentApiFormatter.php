<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use app\models\Agent;
use app\models\AgentVariable3;

final class UserAgentApiFormatter
{
    /**
     * @param AgentVariable3[]|null $variables
     * @return array<string, mixed>|null
     */
    public static function toJson(
        ?Agent $model,
        ?array $variables,
        bool $fullTranslate = false,
    ): ?array {
        if ($model === null && ($variables ?? []) === []) {
            return null;
        }

        return [
            'name' => $model !== null ? $model->name : null,
            'version' => $model !== null ? $model->version : null,
            'variables' => UserAgentVariableApiFormatter::toJson($variables),
        ];
    }
}
