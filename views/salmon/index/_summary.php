<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\i18n\Formatter;
use app\components\widgets\BattleSummaryItemWidget;
use app\models\salmon2Query\Salmon2Summary;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var View $this
 * @var Salmon2Summary $summary
 */

$fmt = Yii::createObject([
    'class' => Formatter::class,
    'nullDisplay' => 'N/A',
]);
?>
<div class="row battles-summary mb-3">
  <div class="col-xs-12">
    <div class="user-label"><?= Html::encode(Yii::t('app', 'Summary: Based on the current filter')) ?></div>
  </div>
  <div class="col-xs-4 col-md-2">
    <div class="user-label"><?= Html::encode(Yii::t('app-salmon2', 'Jobs')) ?></div>
    <div class="user-number"><?= $fmt->asInteger($summary->count) ?></div>
  </div>
  <div class="col-xs-4 col-md-2">
    <div class="user-label"><?= Html::encode(Yii::t('app-salmon2', 'Avg. Waves')) ?></div>
    <div class="user-number"><?= $fmt->asDecimal($summary->avgWaves, 2) ?></div>
  </div>
  <div class="col-xs-4 col-md-2">
    <div class="user-label"><?= Html::encode(Yii::t('app-salmon2', 'Clear %')) ?></div>
    <div class="user-number"><?= $fmt->asPercent($summary->clearRate(3), 1) ?></div>
  </div>
  <div class="col-xs-4 col-md-2">
    <div class="user-label"><?= Html::encode(Yii::t('app-salmon2', 'Wave {waveNumber}', ['waveNumber' => 2])) ?></div>
    <div class="user-number"><?= $fmt->asPercent($summary->clearRate(2), 1) ?></div>
  </div>
  <div class="col-xs-4 col-md-2">
    <div class="user-label"><?= Html::encode(Yii::t('app-salmon2', 'Wave {waveNumber}', ['waveNumber' => 1])) ?></div>
    <div class="user-number"><?= $fmt->asPercent($summary->clearRate(1), 1) ?></div>
  </div>
</div>
<div class="row battles-summary mb-3">
  <div class="col-xs-4 col-md-2">
    <div class="user-label"><?= Html::encode(Yii::t('app-salmon2', 'Golden')) ?></div>
    <div class="user-number">
      <?= BattleSummaryItemWidget::widget([
        'battles' => $summary->golden->avail,
        'total' => $summary->golden->total,
        'min' => $summary->golden->min,
        'max' => $summary->golden->max,
        'median' => $summary->golden->median,
        'q1' => $summary->golden->q1,
        'q3' => $summary->golden->q3,
        'pct5' => $summary->golden->pct5,
        'pct95' => $summary->golden->pct95,
        'stddev' => $summary->golden->stddev,
        'tooltipCategory' => 'app-salmon2',
        'tooltipText' => '{number, plural, =1{1 egg} other{# eggs}} in {battle, plural, =1{1 shift} other{# shifts}}',
        'summary' => Yii::t('app-salmon2', 'Golden'),
      ]) . "\n" ?>
    </div>
  </div>
  <div class="col-xs-4 col-md-2">
    <div class="user-label"><?= Html::encode(Yii::t('app-salmon2', 'Pwr Eggs')) ?></div>
    <div class="user-number">
      <?= BattleSummaryItemWidget::widget([
        'battles' => $summary->power->avail,
        'total' => $summary->power->total,
        'min' => $summary->power->min,
        'max' => $summary->power->max,
        'median' => $summary->power->median,
        'q1' => $summary->power->q1,
        'q3' => $summary->power->q3,
        'pct5' => $summary->power->pct5,
        'pct95' => $summary->power->pct95,
        'stddev' => $summary->power->stddev,
        'tooltipCategory' => 'app-salmon2',
        'tooltipText' => '{number, plural, =1{1 egg} other{# eggs}} in {battle, plural, =1{1 shift} other{# shifts}}',
        'summary' => Yii::t('app-salmon2', 'Pwr Eggs'),
      ]) . "\n" ?>
    </div>
  </div>
  <div class="col-xs-4 col-md-2">
    <div class="user-label"><?= Html::encode(Yii::t('app-salmon2', 'Rescued')) ?></div>
    <div class="user-number">
      <?= BattleSummaryItemWidget::widget([
        'battles' => $summary->rescue->avail,
        'total' => $summary->rescue->total,
        'min' => $summary->rescue->min,
        'max' => $summary->rescue->max,
        'median' => $summary->rescue->median,
        'q1' => $summary->rescue->q1,
        'q3' => $summary->rescue->q3,
        'pct5' => $summary->rescue->pct5,
        'pct95' => $summary->rescue->pct95,
        'stddev' => $summary->rescue->stddev,
        'tooltipCategory' => 'app-salmon2',
        'tooltipText' => '{number, plural, =1{1 time} other{# times}} in {battle, plural, =1{1 shift} other{# shifts}}',
        'summary' => Yii::t('app-salmon2', 'Rescued'),
      ]) . "\n" ?>
    </div>
  </div>
  <div class="col-xs-4 col-md-2">
    <div class="user-label"><?= Html::encode(Yii::t('app-salmon2', 'Deaths')) ?></div>
    <div class="user-number">
      <?= BattleSummaryItemWidget::widget([
        'battles' => $summary->death->avail,
        'total' => $summary->death->total,
        'min' => $summary->death->min,
        'max' => $summary->death->max,
        'median' => $summary->death->median,
        'q1' => $summary->death->q1,
        'q3' => $summary->death->q3,
        'pct5' => $summary->death->pct5,
        'pct95' => $summary->death->pct95,
        'stddev' => $summary->death->stddev,
        'tooltipCategory' => 'app-salmon2',
        'tooltipText' => '{number, plural, =1{1 time} other{# times}} in {battle, plural, =1{1 shift} other{# shifts}}',
        'summary' => Yii::t('app-salmon2', 'Deaths'),
      ]) . "\n" ?>
    </div>
  </div>
</div>
