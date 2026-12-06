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
  'attribute' => 'appearances',
  'contentOptions' => static fn (BossStats $row): array => [
    'class' => 'text-right',
    'data-sort-value' => $row->appearances,
  ],
  'format' => 'integer',
  'headerOptions' => [
    'class' => 'text-center',
    'data' => [
      'sort' => 'int',
      'sort-default' => 'desc',
    ],
  ],
  'label' => Yii::t('app-salmon3', 'Appearances'),
];
