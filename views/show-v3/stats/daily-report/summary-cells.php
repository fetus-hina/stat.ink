<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\show\v3\stats\DailyReportAction;
use app\actions\show\v3\stats\dailyReport\Summary;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var View $this
 * @var Summary $summary
 */

$fmt = Yii::$app->formatter;

$formatStat = static fn (?float $value, int $decimals): string => $value === null
  ? ''
  : $fmt->asDecimal($value, $decimals);

echo Html::tag('td', Html::encode($fmt->asInteger($summary->battles)), ['class' => 'text-right']) . "\n";

echo Html::tag(
  'td',
  Html::encode(
    ($winRate = $summary->winRate()) === null ? '' : $fmt->asPercent($winRate, 1),
  ),
  ['class' => 'text-right'],
) . "\n";

foreach (DailyReportAction::getStatsColumns() as $key => $column) {
  $stats = $summary->stats[$key];
  $decimals = $column['decimals'];
  echo Html::tag(
    'td',
    $stats->avg === null ? '' : Html::tag(
      'span',
      Html::encode($formatStat($stats->avg, $decimals)),
      [
        'class' => 'auto-tooltip',
        'title' => $column['mode']
          ? Yii::t(
            'app-statistics',
            'max={max} min={min} average={avg} median={median} mode={mode} stddev={stddev}',
            [
              'max' => $formatStat($stats->max, $decimals),
              'min' => $formatStat($stats->min, $decimals),
              'avg' => $formatStat($stats->avg, $decimals),
              'median' => $formatStat($stats->med, $decimals),
              'mode' => $formatStat($stats->mod, $decimals),
              'stddev' => $formatStat($stats->sd, $decimals + 1),
            ],
          )
          : Yii::t(
            'app-statistics',
            'max={max} min={min} average={avg} median={median} stddev={stddev}',
            [
              'max' => $formatStat($stats->max, $decimals),
              'min' => $formatStat($stats->min, $decimals),
              'avg' => $formatStat($stats->avg, $decimals),
              'median' => $formatStat($stats->med, $decimals),
              'stddev' => $formatStat($stats->sd, $decimals + 1),
            ],
          ),
      ],
    ),
    ['class' => 'text-right'],
  ) . "\n";
}

echo Html::tag(
  'td',
  Html::encode(
    ($killRatio = $summary->killRatio()) === null ? '' : $fmt->asDecimal($killRatio, 2),
  ),
  ['class' => 'text-right'],
) . "\n";
