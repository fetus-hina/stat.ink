<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\assets\SalmonWorkListAsset;
use app\components\helpers\TypeHelper;
use app\models\User;
use yii\data\BaseDataProvider;
use yii\grid\GridView;
use yii\web\View;

/**
 * @var BaseDataProvider $dataProvider
 * @var User $user
 * @var View $this
 */

SalmonWorkListAsset::register($this);

$columns = [];
foreach (TypeHelper::array(require __DIR__ . '/list-options/columns.php') as $config) {
  $config = TypeHelper::array($config);
  unset($config['-label']);
  $columns[] = $config;
}

echo GridView::widget([
  'beforeRow' => require __DIR__ . '/list-options/before-row.php',
  'columns' => $columns,
  'dataProvider' => $dataProvider,
  'formatter' => require __DIR__ . '/list-options/formatter.php',
  'layout' => '{items}',
  'options' => require __DIR__ . '/list-options/options.php',
  'rowOptions' => require __DIR__ . '/list-options/row-options.php',
  'tableOptions' => require __DIR__ . '/list-options/table-options.php',
]);
