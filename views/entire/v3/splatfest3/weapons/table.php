<?php

/**
 * @copyright Copyright (C) 2024-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\assets\BattleSummaryDialogAsset;
use app\assets\TableResponsiveForceAsset;
use app\models\Splatfest3;
use app\models\Splatfest3StatsWeapon;
use statink\yii2\sortableTable\SortableTableAsset;
use yii\data\ArrayDataProvider;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var Splatfest3 $splatfest
 * @var Splatfest3StatsWeapon[] $models
 * @var View $this
 */

$samples = array_sum(
  array_map(
    static fn (Splatfest3StatsWeapon $model): int => $model->battles,
    $models,
  ),
);

// phpcs:ignore SlevomatCodingStandard.Variables.UnusedVariable -- used by the columns required below
$maxUseRate = $samples > 0
  ? max(
    0.0,
    ...array_map(
      static fn (Splatfest3StatsWeapon $model): float => $model->battles / $samples,
      $models,
    ),
  )
  : 0.0;

// phpcs:ignore SlevomatCodingStandard.Variables.UnusedVariable -- used by the columns required below
$maxWinRate = min(
  0.75,
  max(
    0.0,
    ...array_filter(
      array_map(
        static function (Splatfest3StatsWeapon $model): ?float {
          $wins = $model->wins;
          $battles = $model->battles;
          return $battles > 0 ? $wins / $battles : null;
        },
        $models,
      ),
      static fn (?float $v): bool => $v !== null,
    ),
  ),
);

// Required here, not in the closure below: an arrow function does not capture the variables that only the required
// files use
$columns = require __DIR__ . '/table/columns-weapon.php';

$cacheId = [__FILE__, $splatfest->id, $samples, Yii::$app->language];

BattleSummaryDialogAsset::register($this);
SortableTableAsset::register($this);
TableResponsiveForceAsset::register($this);

?>
<div class="mb-3">
  <p class="mb-1">
    <?= Html::encode(
      vsprintf('%s: %s', [
        Yii::t('app-statistics', 'Samples'),
        Yii::$app->formatter->asInteger($samples),
      ]),
    ) . "\n" ?>
  </p>
  <?= Yii::$app->cache->getOrSet(
    $cacheId,
    static fn (): string => GridView::widget([
      'dataProvider' => Yii::createObject([
        'class' => ArrayDataProvider::class,
        'allModels' => $models,
        'pagination' => false,
        'sort' => false,
      ]),
      'columns' => $columns,
      'emptyCell' => '',
      'emptyText' => '',
      'layout' => '{items}',
      'options' => ['class' => 'grid-view mb-2 table-responsive table-responsive-force'],
      'tableOptions' => ['class' => 'mb-0 table table-condensed table-hover table-sortable table-striped'],
    ]),
    3600,
  ) . "\n" ?>
  <?= Html::tag(
    'p',
    Html::encode('*: p < 0.05 / **: p < 0.01'),
    ['class' => ['mb-2', 'small', 'text-muted', 'text-right']],
  ) . "\n" ?>
</div>
