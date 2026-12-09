<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\assets\RatioAsset;
use app\assets\SimpleWinLosePieAsset;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\View;

/**
 * @var View $this
 * @var int $battles
 * @var int $wins
 */

if ($battles < 1) {
  return;
}

RatioAsset::register($this);
SimpleWinLosePieAsset::register($this);

$this->registerJs('$(".simple-win-lose-pie").simpleWinLosePie();');

echo Html::tag(
  'div',
  Html::tag('div', '', [
    'class' => 'simple-win-lose-pie',
    'data' => [
      'labels' => Json::encode([
        'win' => Yii::t('app-results', 'Win'),
        'lose' => Yii::t('app-results', 'Lose'),
      ]),
      'values' => Json::encode([
        'win' => $wins,
        'lose' => $battles - $wins,
      ]),
    ],
  ]),
  ['class' => 'ratio ratio-1x1 mb-1'],
);
