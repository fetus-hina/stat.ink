<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\show\v3\stats\WinKdStats;
use app\models\User;
use app\models\Weapon3;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 * @var Weapon3 $weapon
 * @var array<string, WinKdStats>|null $stats
 */

$totalBattles = 0;
foreach ($stats ?? [] as $info) {
  $totalBattles += $info->battles;
}

echo Html::tag(
  'td',
  implode('', [
    Html::tag(
      'div',
      $this->render('cell-weapon/main', ['model' => $weapon, 'user' => $user]),
      [
        'style' => 'max-width: 4em',
      ],
    ),
  ]),
  [
    'class' => 'text-center',
    'data' => [
      'sort-value' => $totalBattles,
    ],
  ],
);
