<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\i18n\Formatter;
use app\components\widgets\Icon;
use app\models\Battle3;

return [
  'label' => Yii::t('app-battle', 'Cash'),
  'format' => 'raw',
  'value' => static function (Battle3 $model): ?string {
    if ($model->cash_before === null && $model->cash_after === null) {
      return null;
    }

    $f = Yii::createObject([
      'class' => Formatter::class,
      'nullDisplay' => Icon::unknown(),
    ]);

    return implode(' ', [
      $f->asInteger($model->cash_before),
      Icon::arrowRight(),
      $f->asInteger($model->cash_after),
    ]);
  },
];
