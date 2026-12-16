<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\show\v2\userStatSplatfest\FestSummary;
use app\components\helpers\KillRatio;
use app\components\widgets\BattleSummaryItemWidget;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var View $this
 * @var FestSummary $summary
 */

$f = Yii::$app->formatter;

$label = static fn (string $text): string => Html::tag(
  'div',
  Html::tag('span', Html::encode($text), ['class' => 'auto-tooltip', 'title' => $text]),
  ['class' => 'user-label'],
);

?>
<div class="row battles-summary">
  <div class="col-xs-4 col-md-2 mb-3">
    <?= $label(Yii::t('app', 'Battles')) . "\n" ?>
    <div class="user-number"><?= $f->asInteger($summary->count) ?></div>
  </div>
  <div class="col-xs-4 col-md-2 mb-3">
    <?= $label(Yii::t('app-results', 'Win %')) . "\n" ?>
    <div class="user-number"><?= $summary->win + $summary->lose > 0
      ? $f->asPercent($summary->win / ($summary->win + $summary->lose), 1)
      : Html::encode(Yii::t('app', 'N/A'))
    ?></div>
  </div>
  <div class="col-xs-4 col-md-2 mb-3">
    <?= $label(Yii::t('app-results', 'Avg Kills')) . "\n" ?>
    <div class="user-number">
      <?= BattleSummaryItemWidget::widget([
        'battles' => $summary->kd_present,
        'total' => $summary->kill->total,
        'min' => $summary->kill->min,
        'max' => $summary->kill->max,
        'median' => $summary->kill->median,
        'q1' => $summary->kill->q1,
        'q3' => $summary->kill->q3,
        'pct5' => $summary->kill->pct5,
        'pct95' => $summary->kill->pct95,
        'stddev' => $summary->kill->stddev,
        'tooltipText' => '{number, plural, =1{1 kill} other{# kills}} in {battle, plural, =1{1 battle} other{# battles}}',
        'tooltipCategory' => 'app-results',
        'summary' => Yii::t('app-results', 'Kills'),
      ]) . "\n" ?>
    </div>
  </div>
  <div class="col-xs-4 col-md-2 mb-3">
    <?= $label(Yii::t('app-results', 'Avg Deaths')) . "\n" ?>
    <div class="user-number">
      <?= BattleSummaryItemWidget::widget([
        'battles' => $summary->kd_present,
        'total' => $summary->death->total,
        'min' => $summary->death->min,
        'max' => $summary->death->max,
        'median' => $summary->death->median,
        'q1' => $summary->death->q1,
        'q3' => $summary->death->q3,
        'pct5' => $summary->death->pct5,
        'pct95' => $summary->death->pct95,
        'stddev' => $summary->death->stddev,
        'tooltipText' => '{number, plural, =1{1 death} other{# deaths}} in {battle, plural, =1{1 battle} other{# battles}}',
        'tooltipCategory' => 'app-results',
        'summary' => Yii::t('app-results', 'Deaths'),
      ]) . "\n" ?>
    </div>
  </div>
  <div class="col-xs-4 col-md-2 mb-3">
    <?= $label(Yii::t('app-results', 'Kill Ratio')) . "\n" ?>
    <div class="user-number"><?php
      if (($summary->death->total ?? 0) === 0) {
        if ($summary->kill->total > 0) {
          echo $f->asDecimal(KillRatio::INFINITY, 2);
        } else {
          echo Html::encode(Yii::t('app', 'N/A'));
        }
      } else {
        echo Html::tag(
          'span',
          $f->asDecimal(($summary->kill->total ?? 0) / $summary->death->total, 2),
          [
            'class' => 'auto-tooltip',
            'title' => vsprintf('%s: %s', [
              Yii::t('app-results', 'Kill Rate'),
              $f->asPercent(
                ($summary->kill->total ?? 0) / (($summary->kill->total ?? 0) + $summary->death->total),
                1,
              ),
            ]),
          ],
        );
      }
    ?></div>
  </div>
  <div class="col-xs-4 col-md-2 mb-3">
    <?= $label(Yii::t('app-results', 'Avg Inked')) . "\n" ?>
    <div class="user-number">
      <?= BattleSummaryItemWidget::widget([
        'battles' => $summary->inked_present,
        'total' => $summary->inked->total,
        'min' => $summary->inked->min,
        'max' => $summary->inked->max,
        'median' => $summary->inked->median,
        'q1' => $summary->inked->q1,
        'q3' => $summary->inked->q3,
        'pct5' => $summary->inked->pct5,
        'pct95' => $summary->inked->pct95,
        'stddev' => $summary->inked->stddev,
        'summary' => Yii::t('app-results', 'Avg Inked'),
      ]) . "\n" ?>
    </div>
  </div>
<?php if ($summary->is_v4) { ?>
  <div class="col-xs-4 col-md-2 mb-3">
    <?= $label(Yii::t('app-show-v2', 'Fest Power (Normal)')) . "\n" ?>
    <div class="user-number"><?= $summary->fest_power_v4_normal !== null
      ? Yii::t('app-show-v2', '~{estPower}', [
        'estPower' => $f->asPower(round($summary->fest_power_v4_normal / 10) * 10, 0),
      ])
      : '-'
    ?></div>
  </div>
  <div class="col-xs-4 col-md-2 mb-3">
    <?= $label(Yii::t('app-show-v2', 'Fest Power (Pro)')) . "\n" ?>
    <div class="user-number"><?= $summary->fest_power_v4_pro !== null
      ? $f->asPower($summary->fest_power_v4_pro, 0)
      : '-'
    ?></div>
  </div>
  <div class="col-xs-4 col-md-2 mb-3">
    <?= $label(Yii::t('app-show-v2', 'Clout (Normal)')) . "\n" ?>
    <div class="user-number"><?= ($summary->clout_normal ?? 0) !== 0
      ? $f->asInteger($summary->clout_normal)
      : '-'
    ?></div>
  </div>
  <div class="col-xs-4 col-md-2 mb-3">
    <?= $label(Yii::t('app-show-v2', 'Clout (Pro)')) . "\n" ?>
    <div class="user-number"><?= ($summary->clout_pro ?? 0) !== 0
      ? $f->asInteger($summary->clout_pro)
      : '-'
    ?></div>
  </div>
<?php } else { ?>
  <div class="col-xs-4 col-md-2 mb-3">
    <?= $label(Yii::t('app', 'Fest Power')) . "\n" ?>
    <div class="user-number"><?= $summary->fest_power_v1 !== null
      ? $f->asPower($summary->fest_power_v1, 0)
      : '-'
    ?></div>
  </div>
<?php } ?>
</div>
