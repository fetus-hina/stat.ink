<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\internal\latestBattles;

use app\models\User;
use yii\helpers\ArrayHelper;
use yii\helpers\Url;

use function array_values;

trait UserFormatter
{
    /**
     * @return array<string, mixed>
     */
    protected function formatUser(User $model): array
    {
        return [
            'icon' => ArrayHelper::withoutBlanks([
                $model->userIcon !== null
                    ? Url::to($model->userIcon->url, true)
                    : null,
                Url::to($model->jdenticonUrl, true),
            ])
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
