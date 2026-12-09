<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\DateTimeHelper;
use app\models\Battle3;

return [
  '-label' => Yii::t('app-battle', 'Elapsed Time'),
  'contentOptions' => ['class' => 'cell-elapsed text-right'],
  'headerOptions' => ['class' => 'cell-elapsed'],
  'label' => Yii::t('app-battle', 'Elapsed'),
  'value' => static function (Battle3 $model): ?string {
    $value = DateTimeHelper::elapsedSeconds($model->start_at, $model->end_at);
    return $value !== null && $value > 0
      ? sprintf('%d:%02d', (int)floor($value / 60), $value % 60)
      : null;
  },
];
