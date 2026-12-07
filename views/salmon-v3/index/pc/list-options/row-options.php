<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\Salmon3;
use yii\helpers\ArrayHelper;

return static fn (Salmon3 $model): array => [
  'class' => ArrayHelper::withoutNulls([
    'battle-row',
    $model->has_disconnect ? 'disconnected' : null,
  ]),
];
