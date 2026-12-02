<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\Rank3Helper;
use app\models\Battle3;

return [
  'contentOptions' => ['class' => 'cell-rank'],
  'headerOptions' => ['class' => 'cell-rank'],
  'label' => Yii::t('app', 'Rank'),
  'value' => static fn (Battle3 $model): ?string => Rank3Helper::toName(
    $model->rankBefore,
    $model->rank_before_s_plus,
  ),
];
