<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\salmon\v3\stats\bosses\BossStats;
use yii\web\View;

/**
 * @var View $this
 */

return [
  'contentOptions' => static fn (BossStats $row): array => [
    'class' => 'text-right',
    'data-sort-value' => $row->defeatRate() ?? -1.0,
  ],
  'format' => ['percent', 1],
  'headerOptions' => [
    'class' => 'text-center',
    'data' => [
      'sort' => 'float',
      'sort-default' => 'desc',
    ],
  ],
  'label' => Yii::t('app-salmon3', 'Defeat %'),
  'value' => static fn (BossStats $row): ?float => $row->defeatRate(),
];
