<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use app\models\AgentVariable3;

use function ksort;

use const SORT_STRING;

final class UserAgentVariableApiFormatter
{
    /**
     * @param AgentVariable3[]|null $models
     * @return array<string, string>
     */
    public static function toJson(?array $models): array
    {
        if (($models ?? []) === []) {
            return [];
        }

        $results = [];
        foreach ($models as $model) {
            $results[$model->key] = $model->value;
        }
        ksort($results, SORT_STRING);
        return $results;
    }
}
