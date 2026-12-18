<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\v3\userMiniInfo\items;

use Yii;
use app\models\UserStat3;

return [
    'label' => Yii::t('app-results', 'Inked/min'),
    'format' => ['decimal', 1],
    'value' => static fn (UserStat3 $model): float => $model->agg_seconds !== 0
        ? $model->inked * 60.0 / $model->agg_seconds
        : 0.0,
];
