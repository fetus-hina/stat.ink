<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\StandardError;
use app\components\helpers\TypeHelper;
use app\models\StatWeapon3Assist;
use app\models\StatWeapon3AssistPerVersion;
use app\models\StatWeapon3Death;
use app\models\StatWeapon3DeathPerVersion;
use app\models\StatWeapon3Inked;
use app\models\StatWeapon3InkedPerVersion;
use app\models\StatWeapon3Kill;
use app\models\StatWeapon3KillOrAssist;
use app\models\StatWeapon3KillOrAssistPerVersion;
use app\models\StatWeapon3KillPerVersion;
use app\models\StatWeapon3Special;
use app\models\StatWeapon3SpecialPerVersion;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\web\JsExpression;
use yii\web\View;

/**
 * @var Weapon3Stat[] $data
 * @var View $this
 * @var string $xLabel
 * @var string|string[]|Closure $xGet
 */

$datasetBattles = [
  'type' => 'bar',
  'label' => Yii::t('app', 'Battles'),
  'data' => array_values(
    ArrayHelper::getColumn(
      $data,
      static fn (
        StatWeapon3Assist |
        StatWeapon3AssistPerVersion |
        StatWeapon3Death |
        StatWeapon3DeathPerVersion |
        StatWeapon3Inked |
        StatWeapon3InkedPerVersion |
        StatWeapon3Kill |
        StatWeapon3KillOrAssist |
        StatWeapon3KillOrAssistPerVersion |
        StatWeapon3KillPerVersion |
        StatWeapon3Special |
        StatWeapon3SpecialPerVersion $model,
      ): array => [
        'x' => (int)TypeHelper::floatOrNull(ArrayHelper::getValue($model, $xGet)),
        'y' => $model->battles,
      ],
    ),
  ),
  'backgroundColor' => new JsExpression('window.colorScheme.graph2'),
  'yAxisID' => 'y2',
];

$winPctPoints = array_values(
  ArrayHelper::getColumn(
    $data,
    static fn (
      StatWeapon3Assist |
      StatWeapon3AssistPerVersion |
      StatWeapon3Death |
      StatWeapon3DeathPerVersion |
      StatWeapon3Inked |
      StatWeapon3InkedPerVersion |
      StatWeapon3Kill |
      StatWeapon3KillOrAssist |
      StatWeapon3KillOrAssistPerVersion |
      StatWeapon3KillPerVersion |
      StatWeapon3Special |
      StatWeapon3SpecialPerVersion $model,
    ): array => [
      'x' => (int)TypeHelper::floatOrNull(ArrayHelper::getValue($model, $xGet)),
      'y' => 100.0 * $model->wins / $model->battles,
      'n' => $model->battles,
    ],
  ),
);

$datasetWinPct = [
  'type' => 'line',
  'label' => Yii::t('app-results', 'Win %'),
  'data' => array_values(array_filter($winPctPoints, static fn (array $v): bool => $v['n'] >= 10)),
  'borderColor' => new JsExpression('window.colorScheme.graph1'),
  'backgroundColor' => new JsExpression('window.colorScheme.graph1'),
];

$datasetWinPctErrors = [
  'data' => array_values(array_filter(ArrayHelper::getColumn(
    $data,
    static function (
      StatWeapon3Assist |
      StatWeapon3AssistPerVersion |
      StatWeapon3Death |
      StatWeapon3DeathPerVersion |
      StatWeapon3Inked |
      StatWeapon3InkedPerVersion |
      StatWeapon3Kill |
      StatWeapon3KillOrAssist |
      StatWeapon3KillOrAssistPerVersion |
      StatWeapon3KillPerVersion |
      StatWeapon3Special |
      StatWeapon3SpecialPerVersion $model,
    ) use ($xGet): ?array {
      if ((($err = StandardError::winpct($model->wins, $model->battles)) ?? []) === []) {
        return null;
      }

      return [
        'x' => (int)TypeHelper::floatOrNull(ArrayHelper::getValue($model, $xGet)),
        'yMin' => [100 * $err['min95ci'], 100 * $err['min99ci']],
        'yMax' => [100 * $err['max95ci'], 100 * $err['max99ci']],
      ];
    },
  ), static fn (mixed $v): bool => $v !== null)),
  'errorBarColor' => 'rgba(50, 50, 50, 0.75)',
  'errorBarLineWidth' => 1,
  'errorBarWhiskerColor' => 'rgba(50, 50, 50, 0.75)',
  'errorBarWhiskerLineWidth' => 1,
  'label' => Yii::t('app-entire', 'Error bars'),
  'type' => 'scatterWithErrorBars',
];

$chart = [
  'data' => [
    'datasets' => [
      $datasetWinPct,
      $datasetWinPctErrors,
      $datasetBattles,
    ],
  ],
  'options' => [
    'aspectRatio' => new JsExpression('16/9'),
    'animation' => [
      'duration' => 0,
    ],
    'plugins' => [
      'legend' => [
        'display' => true,
      ],
    ],
    'scales' => [
      'x' => [
        'title' => [
          'display' => false,
          'text' => $xLabel,
        ],
        'type' => 'linear',
      ],
      'y' => [
        'title' => [
          'display' => true,
          'text' => Yii::t('app-results', 'Win %'),
        ],
        'type' => 'linear',
        'min' => 0,
        'max' => 100,
      ],
      'y2' => [
        'position' => 'right',
        'title' => [
          'display' => true,
          'text' => Yii::t('app', 'Battles'),
        ],
        'type' => 'linear',
      ],
    ],
  ],
];

echo Html::tag(
  'div',
  Html::tag('div', '', [
    'class' => 'chart',
    'data' => [
      'chart' => $chart,
    ],
  ]),
  ['class' => 'ratio ratio-16x9'],
);
