<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\components\widgets\v3\Result;
use app\models\Battle3;

return [
  'contentOptions' => ['class' => 'cell-result'],
  'format' => 'raw',
  'headerOptions' => ['class' => 'cell-result'],
  'label' => Yii::t('app-results', 'Result'),
  'value' => static fn (Battle3 $model): string => TypeHelper::nonEmptyStringOrNull(Result::widget([
    'isKnockout' => $model->is_knockout,
    'result' => $model->result,
    'rule' => $model->rule,
    'separator' => mb_chr(0xa0, 'UTF-8'),
  ])) ?? '?',
];
