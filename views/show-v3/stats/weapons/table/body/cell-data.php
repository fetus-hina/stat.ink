<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\show\v3\stats\WinKdStats;
use app\models\Rule3;
use app\models\User;
use app\models\Weapon3;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var Rule3 $rule
 * @var User $user
 * @var View $this
 * @var Weapon3 $weapon
 * @var WinKdStats|null $stats
 */

if ($stats === null) {
  echo Html::tag('td', '', ['data-sort-value' => '0']);
  return;
}

echo Html::tag(
  'td',
  implode('', [
    $this->render('//show-v3/stats/win-kd/chart', [
      'battles' => $stats->battles,
      'wins' => $stats->wins,
    ]),
    $this->render(
      'cell-data-data',
      compact('rule', 'stats', 'user', 'weapon'),
    ),
  ]),
  [
    'data' => [
      'sort-value' => $stats->battles,
    ],
  ],
);
