<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\salmon\v3\stats\bosses\BossStats;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var View $this
 */

return [
  'contentOptions' => static fn (BossStats $row): array => [
    'class' => 'text-center',
    'data-sort-value' => $row->contribution() ?? -1.0,
  ],
  'encodeLabel' => false,
  'format' => 'raw',
  'headerOptions' => [
    'class' => 'auto-tooltip text-center',
    'data' => [
      'sort' => 'float',
      'sort-default' => 'desc',
    ],
  ],
  'label' => Yii::t('app-salmon3', 'Contribution'),
  'value' => static function (BossStats $row): string {
    $contribution = $row->contribution();
    return $contribution === null
      ? ''
      : Html::tag(
        'span',
        Yii::$app->formatter->asPercent($contribution, 1),
        [
          'class' => [
            'label',
            $contribution > 0.25 ? 'label-success' : 'label-danger',
          ],
        ],
      );
  },
];
