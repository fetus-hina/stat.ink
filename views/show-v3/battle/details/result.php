<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\widgets\v3\Result;
use app\models\Battle3;

return [
  'label' => Yii::t('app-results', 'Result'),
  'format' => 'raw',
  'value' => static fn (Battle3 $model): string => Result::widget([
    'isKnockout' => $model->is_knockout,
    'result' => $model->result,
    'rule' => $model->rule,
  ]),
];
