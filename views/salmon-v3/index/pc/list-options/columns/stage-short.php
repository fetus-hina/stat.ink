<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\Salmon3;

return [
  '-label' => Yii::t('app', 'Stage (Short)'),
  'contentOptions' => ['class' => 'cell-map-short'],
  'headerOptions' => ['class' => 'cell-map-short'],
  'label' => Yii::t('app', 'Stage'),
  'value' => static fn (Salmon3 $model): ?string => $model->stage_id !== null
    ? Yii::t('app-map3', $model->stage->short_name ?? '')
    : ($model->big_stage_id !== null ? Yii::t('app-map3', $model->bigStage->short_name ?? '') : null),
];
