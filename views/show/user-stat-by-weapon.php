<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\show\userStatByWeapon\WeaponRow;
use app\components\helpers\TypeHelper;
use app\components\widgets\AdWidget;
use app\components\widgets\BattleFilterWidget;
use app\components\widgets\SnsWidget;
use app\enums\FilterWidgetAction;
use app\models\BattleFilterForm;
use app\models\User;
use statink\yii2\sortableTable\SortableTableAsset;
use yii\data\ArrayDataProvider;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\View;

/**
 * @var BattleFilterForm $filter
 * @var User $user
 * @var View $this
 * @var list<WeaponRow> $list
 */

TypeHelper::instanceOf($this->context, Controller::class)->layout = 'main';
$title = Yii::t('app-battle', '{name}\'s Battle Stats (by Weapon)', ['name' => $user->name]);
$this->title = implode(' | ', [
  Yii::$app->name,
  $title,
]);

$this->registerMetaTag(['name' => 'twitter:card', 'content' => 'summary']);
$this->registerMetaTag(['name' => 'twitter:title', 'content' => $title]);
$this->registerMetaTag(['name' => 'twitter:description', 'content' => $title]);
$this->registerMetaTag(['name' => 'twitter:site', 'content' => '@stat_ink']);
$this->registerMetaTag(['name' => 'twitter:image', 'content' => $user->iconUrl]);
if (!TypeHelper::isBlank($user->twitter)) {
  $this->registerMetaTag(['name' => 'twitter:creator', 'content' => '@' . $user->twitter]);
}

SortableTableAsset::register($this);
?>
<div class="container">
  <h1><?= Html::encode($title) ?></h1>

  <?= SnsWidget::widget() . "\n" ?>

  <div class="row">
    <div class="col-xs-12 col-sm-8 col-md-8 col-lg-9">
      <?= GridView::widget([
        'layout' => '{items}',
        'options' => [
          'class' => 'table-responsive',
        ],
        'tableOptions' => [
          'class' => 'table table-striped table-sortable',
        ],
        'dataProvider' => Yii::createObject([
          'class' => ArrayDataProvider::class,
          'allModels' => $list,
          'sort' => false,
          'pagination' => false,
        ]),
        'columns' => [
          [
            'label' => Yii::t('app', 'Weapon'),
            'headerOptions' => [
              'data-sort' => 'string',
            ],
            'value' => static fn (WeaponRow $row): string => Yii::t('app-weapon', $row->weapon_name),
            'contentOptions' => static fn (WeaponRow $row): array => [
              'data-sort-value' => Yii::t('app-weapon', $row->weapon_name),
            ],
          ],
          [
            'encodeLabel' => false,
            'label' => implode(' ', [
              Html::encode(Yii::t('app', 'Battles')),
              Html::tag('span', '', ['class' => 'fas fa-angle-down arrow']),
            ]),
            'headerOptions' => [
              'data-sort' => 'int',
            ],
            'format' => 'raw',
            'value' => static function (WeaponRow $row) use ($filter): string {
              $params = array_merge($filter->toQueryParams(), ['show/user']);
              $filterParams = $params['filter'] ?? [];
              $params['filter'] = array_merge(
                is_array($filterParams) ? $filterParams : [],
                ['weapon' => $row->weapon_key],
              );
              return Html::a(
                Html::encode(Yii::$app->formatter->asInteger($row->battles)),
                $params,
              );
            },
            'contentOptions' => static fn (WeaponRow $row): array => [
              'data-sort-value' => (string)$row->battles,
              'class' => 'text-right',
            ],
          ],
          [
            'label' => Yii::t('app-results', 'Win %'),
            'headerOptions' => [
              'data-sort' => 'float',
            ],
            'format' => ['percent', 2],
            'value' => static fn (WeaponRow $row): float => $row->winRate(),
            'contentOptions' => static fn (WeaponRow $row): array => [
              'class' => 'text-right',
              'data-sort-value' => (string)$row->winRate(),
            ],
          ],
          [
            'label' => Yii::t('app-results', 'Avg Kills'),
            'headerOptions' => [
              'data-sort' => 'float',
            ],
            'format' => ['decimal', 2],
            'value' => static fn (WeaponRow $row): ?float => $row->killsPerBattle(),
            'contentOptions' => static fn (WeaponRow $row): array => [
              'class' => 'text-right',
              'data-sort-value' => (string)($row->killsPerBattle() ?? -1),
            ],
          ],
          [
            'label' => Yii::t('app-results', 'Avg Deaths'),
            'headerOptions' => [
              'data-sort' => 'float',
            ],
            'format' => ['decimal', 2],
            'value' => static fn (WeaponRow $row): ?float => $row->deathsPerBattle(),
            'contentOptions' => static fn (WeaponRow $row): array => [
              'class' => 'text-right',
              'data-sort-value' => (string)($row->deathsPerBattle() ?? -1),
            ],
          ],
          [
            'label' => Yii::t('app-results', 'Avg KR'),
            'headerOptions' => [
              'data-sort' => 'float',
            ],
            'format' => ['decimal', 3],
            'value' => static fn (WeaponRow $row): ?float => $row->killRatio(),
            'contentOptions' => static fn (WeaponRow $row): array => [
              'class' => 'text-right',
              'data-sort-value' => match (true) {
                $row->kd_available < 1 => '-1',
                $row->deaths === 0 => $row->kills === 0 ? '0.0' : '99.9999',
                default => (string)$row->killRatio(),
              },
            ],
          ],
        ],
        'emptyText' => Yii::t('app', 'There are no data.'),
      ]) . "\n" ?>
    </div>
    <div class="col-xs-12 col-sm-4 col-md-4 col-lg-3">
      <?= BattleFilterWidget::widget([
        'route' => 'show/user-stat-by-weapon',
        'screen_name' => $user->screen_name,
        'filter' => $filter,
        'action' => FilterWidgetAction::Summarize,
        'weapon' => false,
        'result' => false,
      ]) . "\n" ?>
      <?= $this->render('//includes/user-miniinfo', ['user' => $user]) . "\n" ?>
      <?= AdWidget::widget() . "\n" ?>
    </div>
  </div>
</div>
