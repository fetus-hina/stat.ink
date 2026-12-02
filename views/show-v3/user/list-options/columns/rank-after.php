<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\Rank3Helper;
use app\models\Battle3;

return [
  'contentOptions' => ['class' => 'cell-rank-after'],
  'headerOptions' => ['class' => 'cell-rank-after'],
  'label' => Yii::t('app', 'Rank (After)'),
  'value' => static fn (Battle3 $model): ?string => Rank3Helper::toName(
    $model->rankAfter,
    $model->rank_after_s_plus,
  ),
];
