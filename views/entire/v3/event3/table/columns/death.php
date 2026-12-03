<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\widgets\BattleSummaryItemWidget;
use app\models\Event3StatsSpecial;
use app\models\Event3StatsWeapon;
use yii\base\Model;
use yii\grid\GridView;
use yii\helpers\Html;

return [
  'contentOptions' => static fn (Event3StatsSpecial|Event3StatsWeapon $model): array => [
    'class' => 'text-right',
    'data-sort-value' => $model->avg_death,
  ],
  'format' => 'raw',
  'headerOptions' => [
    'data-sort' => 'float',
    'data-sort-default' => 'desc',
  ],
  'label' => Yii::t('app-results', 'Avg Deaths'),
  'value' => static fn (Event3StatsSpecial|Event3StatsWeapon $model): string => BattleSummaryItemWidget::widget([
    'battles' => $model->battles,
    'max' => $model->max_death,
    'median' => $model->p50_death,
    'min' => $model->min_death,
    'pct5' => $model->p05_death,
    'pct95' => $model->p95_death,
    'q1' => $model->p25_death,
    'q3' => $model->p75_death,
    'stddev' => $model->sd_death,
    'summary' => vsprintf('%s - %s', [
      match (true) {
        $model instanceof Event3StatsSpecial => Yii::t('app-special3', $model->special->name),
        $model instanceof Event3StatsWeapon => Yii::t('app-weapon3', $model->weapon->name),
      },
      Yii::t('app-results', 'Avg Deaths'),
    ]),
    'tooltipText' => '',
    'total' => $model->battles * $model->avg_death,
  ]),
];
