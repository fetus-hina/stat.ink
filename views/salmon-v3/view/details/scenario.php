<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Salmon3;

return [
  'contentOptions' => ['class' => 'omit'],
  'format' => 'text',
  'label' => Yii::t('app-salmon3', 'Job Scenario'),
  'value' => static function (Salmon3 $model): ?string {
    $code = $model->scenario_code;
    if (TypeHelper::isBlank($code)) {
      return null;
    }

    $code = (string)preg_replace('/[^A-Z0-9]+/', '', strtoupper($code));
    if (preg_match('/^[A-Z0-9]{16}/', $code) !== 1) {
      return null;
    }

    return implode('-', [
      substr($code, 0, 4),
      substr($code, 4, 4),
      substr($code, 8, 4),
      substr($code, 12, 4),
    ]);
  },
];
