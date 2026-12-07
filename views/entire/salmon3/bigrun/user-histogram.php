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
use app\models\StatBigrunDistribUserAbstract3;
use app\models\StatEggstraWorkDistribUserAbstract3;
use yii\helpers\Html;
use yii\web\JsExpression;
use yii\web\View;

/**
 * @var NormalDistribution|null $estimatedDistrib
 * @var NormalDistribution|null $normalDistrib
 * @var NormalDistribution|null $ruleOfThumbDistrib
 * @var StatBigrunDistribUserAbstract3|StatEggstraWorkDistribUserAbstract3|null $abstract
 * @var View $this
 * @var array<int, int> $histogram
 * @var int|null $chartMax
 */

if ($histogram === []) {
  return;
}

ChartJsAsset::register($this);
ColorSchemeAsset::register($this);
JqueryEasyChartjsAsset::register($this);
RatioAsset::register($this);

$this->registerJs('$(".bigrun-histogram").easyChartJs();');

$datasetHistogram = [
  'backgroundColor' => [ new JsExpression('window.colorScheme.graph2') ],
  'barPercentage' => 1.0,
  'borderColor' => [ new JsExpression('window.colorScheme.graph2') ],
  'borderWidth' => 1,
  'categoryPercentage' => 1.0,
  'data' => array_map(
    static fn (int $x, int $y): array => compact('x', 'y'),
    array_keys($histogram),
    array_values($histogram),
  ),
  'label' => Yii::t('app', 'Users'),
  'type' => 'bar',
];

$makeDistributionData = static function (NormalDistribution $nd) use ($abstract): array {
  assert($abstract !== null);

  $average = $nd->mean();
  $stddev = sqrt($nd->variance());

  $results = [];
  $dataStep = (int)$abstract->histogram_width;
  $makeStep = 2;
  $chartMin = max(0, (int)(floor(($average - $stddev * 3) / $makeStep)) * $makeStep);
  $chartMax = (int)ceil(($average + $stddev * 3) / $makeStep) * $makeStep;
  for ($x = $chartMin; $x <= $chartMax; $x += $makeStep) {
    $results[] = [
      'x' => $x,
      'y' => $nd->pdf($x) * $dataStep * $abstract->users,
    ];
  }

  return $results;
};

$datasetNormalDistrib = null;
if ($normalDistrib !== null && $abstract !== null && $chartMax > 0) {
  $datasetNormalDistrib = [
    'backgroundColor' => [ new JsExpression('window.colorScheme.graph1') ],
    'borderColor' => [ new JsExpression('window.colorScheme.graph1') ],
    'borderWidth' => 2,
    'data' => $makeDistributionData($normalDistrib),
    'label' => Yii::t('app-statistics', 'Normal Distribution'),
    'pointRadius' => 0,
    'type' => 'line',
  ];
}

$datasetEstimatedDistrib = null;
if ($estimatedDistrib !== null && $abstract !== null && $chartMax > 0) {
  $datasetEstimatedDistrib = [
    'backgroundColor' => [ new JsExpression('window.colorScheme.moving1') ],
    'borderColor' => [ new JsExpression('window.colorScheme.moving1') ],
    'borderWidth' => 2,
    'data' => $makeDistributionData($estimatedDistrib),
    'label' => Yii::t('app-entire', 'Overall Estimates'),
    'pointRadius' => 0,
    'type' => 'line',
  ];
}

$datasetRuleOfThumbDistrib = null;
if (($datasetEstimatedDistrib ?? []) === [] && $ruleOfThumbDistrib !== null && $abstract !== null && $chartMax > 0) {
  $datasetRuleOfThumbDistrib = [
    'backgroundColor' => [ new JsExpression('window.colorScheme.moving1') ],
    'borderColor' => [ new JsExpression('window.colorScheme.moving1') ],
    'borderWidth' => 2,
    'borderDash' => [5, 5],
    'data' => $makeDistributionData($ruleOfThumbDistrib),
    'label' => Yii::t('app-entire', 'Empirical Estimates'),
    'pointRadius' => 0,
    'type' => 'line',
  ];
}

?>
<?= Html::tag('div', '', [
  'class' => 'bigrun-histogram ratio ratio-4x3',
  'data' => [
    'chart' => [
      'data' => [
        'datasets' => array_values(array_filter([
          $datasetRuleOfThumbDistrib,
          $datasetEstimatedDistrib,
          $datasetNormalDistrib,
          $datasetHistogram,
        ], static fn (mixed $v): bool => $v !== null)),
      ],
      'options' => [
        'animation' => ['duration' => 0],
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
            'min' => 0,
            'offset' => true,
            'title' => [
              'display' => true,
              'text' => Yii::t('app-salmon2', 'Golden Eggs'),
            ],
            'type' => 'linear',
            'ticks' => [
              'precision' => 0,
              'stepSize' => $abstract->histogram_width ?? 5,
            ],
          ],
          'y' => [
            'min' => 0,
            'title' => [
              'display' => true,
              'text' => Yii::t('app', 'Users'),
            ],
            'type' => 'linear',
          ],
        ],
      ],
    ],
  ],
]) . "\n" ?>
<?php if ($estimatedDistrib !== null && ($datasetEstimatedDistrib ?? []) !== []) { ?>
<p class="mt-0 mb-3 text-muted small">
  <?= vsprintf('%s: %s %s', [
    Html::encode(Yii::t('app-entire', 'Overall Estimates')),
    implode(' ', [
      Html::encode(Yii::t('app-entire', 'The estimated distribution of the overall game, as estimated from the official results.')),
      Html::encode(Yii::t('app-entire', 'Just scaled for easy contrast, the Y-axis value does not directly indicate the number of people.')),
    ]),
    sprintf('(μ=%.2f, σ=%.2f)', $estimatedDistrib->mean(), sqrt($estimatedDistrib->variance())),
  ]) . "\n" ?>
</p>
<?php } ?>
<?php if ($ruleOfThumbDistrib !== null && ($datasetRuleOfThumbDistrib ?? []) !== []) { ?>
<p class="mt-0 mb-3 text-muted small">
  <?= vsprintf('%s: %s %s', [
    Html::encode(Yii::t('app-entire', 'Empirical Estimates')),
    implode(' ', [
      Html::encode(Yii::t('app-entire', 'This is a wild guess based on past results and {siteName} posts.', ['siteName' => Yii::$app->name])),
      Html::encode(Yii::t('app-entire', 'Just scaled for easy contrast, the Y-axis value does not directly indicate the number of people.')),
      Html::encode(Yii::t('app-entire', 'The data contains a large error margins.')),
      Html::tag('b', Html::encode(Yii::t('app-entire', 'This data is basically not informative.'))),
    ]),
    sprintf('(μ=%.2f, σ=%.2f)', $ruleOfThumbDistrib->mean(), sqrt($ruleOfThumbDistrib->variance())),
  ]) . "\n" ?>
</p>
<?php } ?>
