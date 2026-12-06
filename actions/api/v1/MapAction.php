<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v1;

use Override;
use Yii;
use app\models\Map;
use yii\web\ViewAction as BaseAction;

use function array_map;

final class MapAction extends BaseAction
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
            static fn ($map): array => $map->toJsonArray(),
            Map::find()->orderBy('{{map}}.[[id]] ASC')->all(),
        );
    }
}
