<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\show\v3\stats\WinKdStats;
use app\models\Map3;
use app\models\Rule3;
use app\models\User;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var Map3 $map
 * @var Rule3 $rule
 * @var User $user
 * @var View $this
 * @var WinKdStats|null $stats
 */

if ($stats === null) {
  echo Html::tag('td', '');
  return;
}

echo Html::tag(
  'td',
  implode('', [
    $this->render('//show-v3/stats/win-kd/chart', [
      'battles' => $stats->battles,
      'wins' => $stats->wins,
    ]),
    $this->render('cell-data-data', compact('map', 'rule', 'stats', 'user')),
  ]),
);
