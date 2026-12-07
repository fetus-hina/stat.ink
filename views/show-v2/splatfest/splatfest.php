<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\show\v2\userStatSplatfest\FestSummary;
use app\models\Splatfest2;
use app\models\User;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var Splatfest2 $fest
 * @var User $user
 * @var View $this
 * @var FestSummary|null $summary
 */

if ($summary === null || $summary->count === 0) {
  return;
}

echo '<hr>';
echo Html::tag(
  'div',
  implode('', [
    $this->render('//show-v2/splatfest/detail/heading', ['fest' => $fest, 'user' => $user]),
    Html::tag(
      'div',
      implode('', [
        $this->render('//show-v2/splatfest/detail/summary', ['summary' => $summary]),
        $summary->fest_power_v4_normal !== null
          ? $this->render('//show-v2/splatfest/detail/festpower', [
            'fest' => $fest,
            'label' => Yii::t('app-show-v2', 'Splatfest Power (Normal)'),
            'lobby' => 'fest_normal',
            'user' => $user,
          ])
          : '',
        $summary->fest_power_v4_pro !== null
          ? $this->render('//show-v2/splatfest/detail/festpower', [
            'fest' => $fest,
            'label' => Yii::t('app-show-v2', 'Splatfest Power (Pro)'),
            'lobby' => 'standard',
            'user' => $user,
          ])
          : '',
        $summary->fest_power_v1 !== null
          ? $this->render('//show-v2/splatfest/detail/festpower', [
            'fest' => $fest,
            'label' => Yii::t('app', 'Splatfest Power'),
            'lobby' => ['standard', 'squad_4'],
            'user' => $user,
          ])
          : '',
      ]),
      ['class' => 'ml-4'],
    ),
  ]),
  ['class' => 'mb-3', 'id' => $fest->permaID],
);
