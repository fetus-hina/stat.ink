<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\widgets\TimestampColumnWidget;
use app\models\Battle3;

return [
  'label' => Yii::t('app-battle', 'Battle Start'),
  'format' => 'raw',
  'value' => static function (Battle3 $model): ?string {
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
