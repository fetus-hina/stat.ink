<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use MathPHP\Exception\BadDataException;
use MathPHP\Statistics\Regression\Linear as LinearRegression;
use app\components\grid\WinRateCorrelationFilter;
use app\components\helpers\StandardError;
use app\components\helpers\TypeHelper;
use app\models\StatWeapon3Usage;
use app\models\StatWeapon3UsagePerVersion;
use app\models\StatWeapon3XUsage;
use app\models\StatWeapon3XUsagePerVersion;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\web\JsExpression;
use yii\web\View;

/**
 * @var StatWeapon3Usage[]|StatWeapon3UsagePerVersion[]|StatWeapon3XUsage[]|StatWeapon3XUsagePerVersion[] $data
 * @var string|Closure(StatWeapon3Usage|StatWeapon3UsagePerVersion|StatWeapon3XUsage|StatWeapon3XUsagePerVersion): (int|float|null) $getX
 * @var string $xLabel
 * @var View $this
 */

// Empty statement on purpose: without it, PHPStan attaches the @var block above
// to the assignment to $data and the right-hand side cannot see $data and the others.
; // phpcs:ignore SlevomatCodingStandard.PHP.UselessSemicolon.UselessSemicolon

$data = array_values(
  array_filter(
    $data,
    // The same weapons as the correlation coefficient in the table
    static fn (StatWeapon3Usage|StatWeapon3UsagePerVersion|StatWeapon3XUsage|StatWeapon3XUsagePerVersion $model): bool => $model->battles >= WinRateCorrelationFilter::MIN_BATTLES,
  ),
);
if ($data === []) {
  return;
}

// Weapons without a value are not plotted; $plotted keeps the weapons of $xyPoints in the same order
$plotted = [];
$xyPoints = [];
foreach ($data as $model) {
  $x = TypeHelper::floatOrNull(ArrayHelper::getValue($model, $getX));
  if ($x !== null) {
    $plotted[] = $model;
    $xyPoints[] = [
      'x' => $x,
      'y' => 100.0 * $model->wins / $model->battles,
    ];
  }
}
if ($xyPoints === []) {
  return;
}

// 相関係数 (null if too few weapons or undefined)
$correlationCoefficient = WinRateCorrelationFilter::coefficient($plotted, $getX);

// 回帰直線
try {
  $regression = $correlationCoefficient !== null && abs($correlationCoefficient) >= 0.2
    ? new LinearRegression(
      array_map(
        static fn (array $v): array => [$v['x'], $v['y']],
        $xyPoints,
      ),
    )
    : null;
} catch (BadDataException) {
  $regression = null;
}

$datasetPoints = [
  'type' => 'scatter',
  'label' => Yii::t('app-results', 'Win %'),
  'labels' => array_map(
    static function (StatWeapon3Usage|StatWeapon3UsagePerVersion|StatWeapon3XUsage|StatWeapon3XUsagePerVersion $model): string {
      $weaponName = Yii::t('app-weapon3', $model->weapon->name ?? '?');
      $err = StandardError::winpct($model->wins, $model->battles);
      $f = Yii::$app->formatter;
      return ($err ?? []) !== []
        ? vsprintf('%s (%s: %s %s)', [
          $weaponName,
          $f->asPercent($model->wins / $model->battles, 2),
          Yii::t('app-entire', '{pct}% CI', [
            'pct' => 99,
          ]),
          Yii::t('app', '{from} - {to}', [
            'from' => $f->asPercent($err['min99ci'], 2),
            'to' => $f->asPercent($err['max99ci'], 2),
          ]),
        ])
        : $weaponName;
    },
    $plotted,
  ),
  'data' => $xyPoints,
  'backgroundColor' => new JsExpression('window.colorScheme.graph2'),
];

$datasetLinerRegression = null;
if ($regression !== null) {
  $tmpXList = array_map(static fn (array $v): float => $v['x'], $xyPoints);
  $tmpMinX = min($tmpXList);
  $tmpMaxX = max($tmpXList);

  $datasetLinerRegression = [
    'type' => 'line',
    'label' => $regression->getEquation(),
    'fill' => false,
    'borderColor' => new JsExpression('window.colorScheme.graph1'),
    'borderWidth' => 1.5,
    'pointRadius' => 0,
    'data' => [
      [
        'x' => $tmpMinX - 0.01,
        'y' => $regression->evaluate($tmpMinX - 0.01),
      ],
      [
        'x' => $tmpMaxX + 0.01,
        'y' => $regression->evaluate($tmpMaxX + 0.01),
      ],
    ],
  ];
}

$chart = [
  'data' => [
    'datasets' => array_filter(
      [
        $datasetPoints,
        $datasetLinerRegression,
      ],
      static fn (mixed $v): bool => $v !== null,
    ),
  ],
  'options' => [
    'aspectRatio' => new JsExpression('16/9'),
    'animation' => [
      'duration' => 0,
    ],
    'plugins' => [
      'legend' => [
        'display' => false,
      ],
      'tooltip' => [
        'callbacks' => [
          'label' => new JsExpression('ctx => ctx.dataset.labels[ctx.dataIndex]'),
        ],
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
      ],
    ],
  ],
];

echo Html::tag(
  'div',
  Html::tag(
    'div',
    Html::tag(
      'div',
      implode('', [
        Html::tag('h3', Html::encode($xLabel), ['class' => 'text-center mb-1 h4']),
        Html::tag(
          'div',
          Html::tag(
            'div',
            '',
            [
              'class' => 'chart',
              'data' => [
                'chart' => $chart,
              ],
            ],
          ),
          ['class' => 'ratio ratio-16x9 mb-2'],
        ),
        Html::tag(
          'p',
          Html::encode(
            vsprintf('%s: %s', [
              Yii::t('app-entire', 'Correlation Coefficient'),
              Yii::$app->formatter->asDecimal($correlationCoefficient, 3),
            ]),
          ),
          ['class' => 'small text-muted text-right mb-1'],
        ),
        Html::tag(
          'p',
          Html::encode(
            vsprintf('%s: %s', [
              Yii::t('app-entire', 'Regression Line'),
              $regression !== null ? $regression->getEquation() : Yii::t('app', 'N/A'),
            ]),
          ),
          ['class' => 'small text-muted text-right mb-1'],
        ),
      ]),
      ['class' => 'panel-body pb-2'],
    ),
    ['class' => 'panel panel-default shadow-sm'],
  ),
  ['class' => 'col-xs-12 col-lg-6 mb-3'],
);
