<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use MathPHP\Probability\Distribution\Continuous\Normal as NormalDistribution;
use app\assets\ChartJsAsset;
use app\assets\ColorSchemeAsset;
use app\assets\JqueryEasyChartjsAsset;
use app\assets\RatioAsset;
use app\models\Splatfest3;
use yii\helpers\Html;
use yii\web\JsExpression;
use yii\web\View;

/**
 * @var Splatfest3 $splatfest
 * @var View $this
 */

$abstract = $splatfest->splatfest3StatsPower;
$histogram = [];
foreach ($splatfest->splatfest3StatsPowerHistograms as $model) {
  $histogram[$model->class_value] = $model->battles;
}
ksort($histogram, SORT_NUMERIC);

if ($abstract === null || $histogram === []) {
  return;
}

ChartJsAsset::register($this);
ColorSchemeAsset::register($this);
JqueryEasyChartjsAsset::register($this);
RatioAsset::register($this);

$this->registerJs('$(".histogram").easyChartJs();');

$datasetHistogram = [
  'backgroundColor' => [
    new JsExpression('window.colorScheme.graph2'),
  ],
  'barPercentage' => 1.0,
  'borderColor' => [
    new JsExpression('window.colorScheme.graph2'),
  ],
  'borderWidth' => 1,
  'categoryPercentage' => 1.0,
  'data' => array_map(
    static fn (int $x, int $y): array => compact('x', 'y'),
    array_keys($histogram),
    array_values($histogram),
  ),
  'label' => Yii::t('app', 'Battles'),
  'type' => 'bar',
];

$datasetNormalDistrib = null;
if (
  $abstract->agg_battles >= 20 &&
  $abstract->maximum > 0 &&
  $abstract->average !== null &&
  $abstract->stddev !== null &&
  $abstract->stddev > 0
) {
  $average = $abstract->average;
  $stddev = $abstract->stddev;
  $makeDistributionData = static function (NormalDistribution $nd) use ($abstract, $average, $stddev): array {
    $results = [];
    $dataStep = (int)$abstract->histogram_width;
    $makeStep = 2;
    $chartMin = max(
      0,
      (int)(floor($average - 3 * $stddev) / $makeStep) * $makeStep,
    );
    $chartMax = (int)(ceil($average + 3 * $stddev) / $makeStep) * $makeStep;
    for ($x = $chartMin; $x <= $chartMax; $x += $makeStep) {
      $results[] = [
        'x' => $x,
        'y' => $nd->pdf($x) * $dataStep * $abstract->agg_battles,
      ];
    }
    return $results;
  };

  $datasetNormalDistrib = [
    'backgroundColor' => [ new JsExpression('window.colorScheme.graph1') ],
    'borderColor' => [ new JsExpression('window.colorScheme.graph1') ],
    'borderWidth' => 2,
    'data' => $makeDistributionData(
      new NormalDistribution($average, $stddev),
    ),
    'label' => Yii::t('app-statistics', 'Normal Distribution'),
    'pointRadius' => 0,
    'type' => 'line',
  ];
}

?>
<?= Html::tag('div', '', [
  'class' => 'histogram ratio ratio-4x3 mb-3',
  'style' => [
    'max-width' => '480px',
  ],
  'data' => [
    'chart' => [
      'data' => [
        'datasets' => array_values(
          array_filter(
            [
              $datasetNormalDistrib,
              $datasetHistogram,
            ],
            static fn ($v): bool => $v !== null,
          ),
        ),
      ],
      'options' => [
        'animation' => [
          'duration' => 0,
        ],
        'aspectRatio' => 4 / 3, // 16 / 10,
        'plugins' => [
          'legend' => [
            'display' => true,
            'reverse' => true,
          ],
          'tooltip' => [
            'enabled' => false,
          ],
        ],
        'scales' => [
          'x' => [
            'grid' => [
              'offset' => false,
            ],
            'offset' => true,
            'title' => [
              'display' => true,
              'text' => Yii::t('app', 'Splatfest Power'),
            ],
            'type' => 'linear',
            'ticks' => [
              'precision' => 0,
              'stepSize' => (int)$abstract->histogram_width,
            ],
          ],
          'y' => [
            'min' => 0,
            'title' => [
              'display' => true,
              'text' => Yii::t('app', 'Battles'),
            ],
            'type' => 'linear',
          ],
        ],
      ],
    ],
  ],
]) . "\n" ?>
