<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\internal\latestBattles;

use app\components\helpers\TypeHelper;
use app\models\User;
use yii\helpers\Url;

use function array_filter;
use function array_values;

trait UserFormatter
{
    /**
     * @return array<string, mixed>
     */
    protected function formatUser(User $model): array
    {
        return [
            'icon' => array_filter([
                $model->userIcon !== null
                    ? Url::to($model->userIcon->url, true)
                    : null,
                Url::to($model->jdenticonUrl, true),
            ], static fn (mixed $v): bool => !TypeHelper::isBlank($v))
                |> array_values(...),
            'name' => $model->name,
            'url' => Url::to(
                ['show-user/profile',
                    'screen_name' => $model->screen_name,
                ],
                true,
            ),
        ];
    }
}
