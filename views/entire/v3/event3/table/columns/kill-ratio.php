<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\KillRatio;
use app\components\widgets\KillRatioBadgeWidget;
use app\models\Event3StatsSpecial;
use app\models\Event3StatsWeapon;
use yii\helpers\Html;

$ratio = static fn (Event3StatsSpecial|Event3StatsWeapon $model): ?float => $model->avg_death === null
  ? null
  : KillRatio::fromAverages($model->avg_kill ?? 0.0, $model->avg_death);

return [
  'contentOptions' => static fn (Event3StatsSpecial|Event3StatsWeapon $model): array => [
    'class' => 'text-right',
    'data-sort-value' => $ratio($model) ?? '',
  ],
  'format' => 'raw',
  'headerOptions' => [
    'data-sort' => 'float',
    'data-sort-default' => 'desc',
  ],
  'label' => Yii::t('app-results', 'Kill Ratio'),
  'value' => static function (Event3StatsSpecial|Event3StatsWeapon $model) use ($ratio): string {
    $kr = $ratio($model);
    if ($kr === null) {
      return '';
    }

    return implode(' ', [
      Html::encode(Yii::$app->formatter->asDecimal($kr, 3)),
      KillRatioBadgeWidget::widget(['killRatio' => $kr]),
    ]);
  },
];
