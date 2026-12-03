<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\widgets\TimestampColumnWidget;
use app\models\Salmon3;

return [
  'label' => Yii::t('app-salmon2', 'Job Started'),
  'format' => 'raw',
  'value' => static function (Salmon3 $model): ?string {
    if ($model->start_at === null) {
      return null;
    }

    return TimestampColumnWidget::widget([
      'value' => $model->start_at,
      'showRelative' => true,
      'formatter' => Yii::$app->formatter,
    ]);
  },
];
