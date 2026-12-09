<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\DateTimeHelper;
use app\models\Battle3;

return [
  'label' => Yii::t('app-battle', 'Elapsed Time'),
  'value' => static function (Battle3 $model): ?string {
    $value = DateTimeHelper::elapsedSeconds($model->start_at, $model->end_at);
    if ($value === null || $value < 0 || $value > 900) {
      return null;
    }

    return vsprintf('%d:%02d (%s)', [
      (int)floor($value / 60),
      $value % 60,
      Yii::t('app-battle', '{sec,plural,=1{# second} other{# seconds}}', ['sec' => $value]),
    ]);
  },
];
