<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\show\v3\stats\WinKdStats;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var View $this
 * @var WinKdStats $stats
 */

$fmt = Yii::$app->formatter;

$f = static fn (string $label, ?float $value, ?float $stddev): string => $value === null
  ? '-'
  : Html::tag(
    'span',
    $fmt->asDecimal($value, 1),
    [
      'class' => 'auto-tooltip',
      'title' => vsprintf('%s: %s', [
        $label,
        $stddev === null
          ? $fmt->asDecimal($value, 3)
          : vsprintf('%s (σ=%s)', [
            $fmt->asDecimal($value, 3),
            $fmt->asDecimal($stddev, 3),
          ]),
      ]),
    ],
  );

echo Html::tag(
  'div',
  implode(' / ', [
    $f(
      Yii::t('app-results', 'Avg Kills'),
      $stats->kills,
      $stats->killStddev,
    ),
    $f(
      Yii::t('app-results', 'Avg Deaths'),
      $stats->deaths,
      $stats->deathStddev,
    ),
  ]),
  [
    'class' => [
      'mb-1',
      'nobr',
      'small',
      'text-center',
    ],
  ],
);
