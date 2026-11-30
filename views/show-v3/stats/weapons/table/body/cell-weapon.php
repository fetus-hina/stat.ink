<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Battle3FilterForm;
use app\models\Rule3;
use app\models\User;
use app\models\Weapon3;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 * @var Weapon3 $weapon
 * @var array<string, array<string, mixed>>|null $stats
 */

$totalBattles = 0;
if ($stats) {
  foreach ($stats as $info) {
    $totalBattles += TypeHelper::intOrNull(ArrayHelper::getValue($info, 'battles')) ?? 0;
  }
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
