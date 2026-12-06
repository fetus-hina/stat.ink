<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v2;

use Override;
use Yii;
use app\models\Mode2;
use yii\web\ViewAction as BaseAction;

use function array_map;

final class RuleAction extends BaseAction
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
            static fn (Mode2 $mode): array => $mode->toJsonArray(),
            Mode2::find()->with('rules')->all(),
        );
    }
}
