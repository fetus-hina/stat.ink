<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\salmon\v3\stats\bosses\BossStats;
use app\models\User;
use yii\helpers\Html;
use yii\web\AssetManager;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 */

return [
  'contentOptions' => static fn (BossStats $row): array => [
    'class' => 'text-right',
    'data-sort-value' => $row->myDefeatRate() ?? -1.0,
  ],
  'encodeLabel' => false,
  'format' => ['percent', 1],
  'headerOptions' => [
    'class' => 'auto-tooltip text-center',
    'data' => [
      'sort' => 'float',
      'sort-default' => 'desc',
    ],
    'title' => Yii::t('app-salmon3', 'Defeated by {user}', ['user' => $user->name]),
  ],
  'label' => Html::encode($user->name),
  'value' => static fn (BossStats $row): ?float => $row->myDefeatRate(),
];
