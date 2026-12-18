<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\assets\ChartJsAsset;
use app\assets\ChartJsErrorBarsAsset;
use app\assets\ColorSchemeAsset;
use app\assets\JqueryEasyChartjsAsset;
use app\components\helpers\StandardError;
use app\components\helpers\TypeHelper;
use app\models\Map3;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\web\JsExpression;
use yii\web\View;

/**
 * @var View $this
 * @var array<int, Map3> $stages
 * @var array{map_id: int, battles: int, attacker_wins: int}[] $tricolorStats
 */

$fmt = Yii::$app->formatter;

$labels = [];
$dataSets = [];
$rowId = 0;

// The win % of the attackers and its confidence intervals, or null if it can not be estimated
$make = static function (int $rowId, int $wins, int $battles): ?array {
  $errInfo = StandardError::winpct($wins, $battles);
  return ($errInfo ?? []) !== []
    ? [
      'x' => $errInfo['rate'] * 100,
      'xMax' => [$errInfo['max95ci'] * 100, $errInfo['max99ci'] * 100],
      'xMin' => [$errInfo['min95ci'] * 100, $errInfo['min99ci'] * 100],
      'y' => $rowId,
    ]
    : null;
};

if (
  count($tricolorStats) > 1 &&
  (($dataSet = $make(
    $rowId,
    (int)array_sum(ArrayHelper::getColumn($tricolorStats, 'attacker_wins')),
    (int)array_sum(ArrayHelper::getColumn($tricolorStats, 'battles')),
  )) ?? []) !== []
) {
  $labels[] = Yii::t('app', 'Total');
  $dataSets[] = $dataSet;
  ++$rowId;
}

foreach ($tricolorStats as $row) {
  if ((($dataSet = $make($rowId, (int)$row['attacker_wins'], (int)$row['battles'])) ?? []) === []) {
    continue;
  }

  $labels[] = vsprintf('%s (%s)', [
    TypeHelper::nonEmptyStringOrNull(Yii::t('app-map3', $stages[$row['map_id']]->short_name ?? '')) ?? sprintf('#%d', $row['map_id']),
    $fmt->asInteger($row['battles']),
  ]);
  $dataSets[] = $dataSet;
  ++$rowId;
}

if ($labels === [] || $dataSets === []) {
  return;
}

ChartJsAsset::register($this);
ChartJsErrorBarsAsset::register($this);
ColorSchemeAsset::register($this);
JqueryEasyChartjsAsset::register($this);

$this->registerJs('$(".splatfest3-chart-attacker").easyChartJs();');

$min99ci = min(array_map(static fn (array $v): mixed => $v['xMin'][1], $dataSets));
$max99ci = max(array_map(static fn (array $v): mixed => $v['xMax'][1], $dataSets));

$chartRangeOneSide = max(
    20,
    (int)abs(50 - ceil($min99ci)),
    (int)abs(50 - ceil($max99ci)),
);
$chartRangeOneSide = (int)ceil($chartRangeOneSide / 10) * 10;

?>
<?= Html::tag('div', '', [
  'class' => 'splatfest3-chart-attacker mb-1',
  'style' => [
    'height' => sprintf('%dem', (int)(count($labels) * 2.25 + 5)),
  ],
  'data' => [
    'chart' => [
      'data' => [
        'datasets' => [[
          'backgroundColor' => new JsExpression('window.colorScheme.graph1'),
          'borderColor' => new JsExpression('window.colorScheme.graph1'),
          'data' => $dataSets,
          'errorBarLineWidth' => [1, 1],
          'errorBarWhiskerLineWidth' => [1, 1],
          'fill' => true,
          'label' => Yii::t('app-results', 'Win %'),
          'type' => 'barWithErrorBars',
        ]],
        'labels' => $labels,
      ],
      'options' => [
        'animation' => [
          'duration' => 0,
        ],
        'maintainAspectRatio' => false,
        'indexAxis' => 'y',
        'plugins' => [
          'legend' => [
            'display' => false,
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
            'max' => min(100, 50 + $chartRangeOneSide),
            'min' => max(0, 50 - $chartRangeOneSide),
            'offset' => false,
            'position' => 'top',
            'ticks' => [
              'precision' => 0,
              'stepSize' => 10,
            ],
            'title' => [
              'display' => true,
              'text' => Yii::t('app-entire', 'Attacker Team Win Rate') . ' (%)',
            ],
            'type' => 'linear',
          ],
          'y' => [
            'offset' => true,
          ],
        ],
      ],
    ],
  ],
]) . "\n" ?>
<?= Html::tag(
  'p',
  Html::encode(
    Yii::t('app-entire', 'Error bars: 95% confidence interval (estimated) & 99% confidence interval (estimated)'),
  ),
  [
    'class' => [
      'mb-3',
      'small',
      'text-end',
      'text-muted',
      'text-right',
    ],
  ],
) . "\n" ?>
