<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\assets\TableResponsiveForceAsset;
use app\components\helpers\TypeHelper;
use app\models\Event3StatsSpecial;
use app\models\Event3StatsWeapon;
use statink\yii2\sortableTable\SortableTableAsset;
use yii\data\ActiveDataProvider;
use yii\db\ActiveQuery;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var ActiveDataProvider $provider
 * @var View $this
 * @var int $samples
 */

$modelClass = TypeHelper::instanceOf($provider->query, ActiveQuery::class)->modelClass;
if (
  $modelClass !== Event3StatsSpecial::class &&
  $modelClass !== Event3StatsWeapon::class
) {
  throw new LogicException('Unexpected model class');
}

$models = [];
foreach ($provider->getModels() as $model) {
  $models[] = $model instanceof Event3StatsSpecial || $model instanceof Event3StatsWeapon
    ? $model
    : throw new LogicException('Unexpected model');
}

// phpcs:ignore SlevomatCodingStandard.Variables.UnusedVariable -- used by the columns required below
$maxUseRate = $samples > 0
  ? max(
    0.0,
    ...array_map(
      static fn (Event3StatsSpecial|Event3StatsWeapon $model): float => $model->battles / $samples,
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
        static function (Event3StatsSpecial|Event3StatsWeapon $model): ?float {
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

$columns = match ($modelClass) {
  Event3StatsSpecial::class => require __DIR__ . '/table/columns-special.php',
  Event3StatsWeapon::class => require __DIR__ . '/table/columns-weapon.php',
};

TableResponsiveForceAsset::register($this);
SortableTableAsset::register($this);

?>
<div class="mb-3">
  <?= GridView::widget([
    'columns' => $columns,
    'dataProvider' => $provider,
    'emptyCell' => '',
    'emptyText' => '',
    'layout' => '{items}',
    'options' => ['class' => 'grid-view mb-2 table-responsive table-responsive-force'],
    'tableOptions' => ['class' => 'mb-0 table table-condensed table-hover table-sortable table-striped'],
  ]) . "\n" ?>
  <?= Html::tag(
    'p',
    Html::encode('*: p < 0.05 / **: p < 0.01'),
    ['class' => ['mb-2', 'small', 'text-muted', 'text-right']],
  ) . "\n" ?>
</div>
