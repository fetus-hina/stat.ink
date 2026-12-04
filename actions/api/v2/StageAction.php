<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v2;

use Override;
use Yii;
use app\models\Map2;
use yii\web\ViewAction as BaseAction;

use function array_map;

use const SORT_ASC;

final class StageAction extends BaseAction
{
    /**
     * @return array<mixed>
     */
    #[Override]
    public function run(): array
    {
        $response = Yii::$app->getResponse();
        $response->format = 'json';
        return array_map(
            static fn (Map2 $map): array => $map->toJsonArray(),
            Map2::find()->orderBy(['id' => SORT_ASC])->all(),
        );
    }
}
