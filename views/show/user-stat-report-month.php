<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\show\userStatReport\ReportRow;
use app\assets\UserStatReportAsset;
use app\components\helpers\TypeHelper;
use app\components\widgets\AdWidget;
use app\components\widgets\Icon;
use app\components\widgets\SnsWidget;
use app\models\User;
use yii\data\ArrayDataProvider;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 * @var list<ReportRow> $list
 * @var string|null $next
 * @var string|null $prev
 */

$title = Yii::t('app-battle', '{name}\'s Battle Report', ['name' => $user->name]);

TypeHelper::instanceOf($this->context, Controller::class)->layout = 'main';
$this->title = implode(' | ', [
  Yii::$app->name,
  $title,
]);

$this->registerMetaTag(['name' => 'twitter:card', 'content' => 'summary']);
$this->registerMetaTag(['name' => 'twitter:title', 'content' => $title]);
$this->registerMetaTag(['name' => 'twitter:description', 'content' => $title]);
$this->registerMetaTag(['name' => 'twitter:site', 'content' => '@stat_ink']);
$this->registerMetaTag(['name' => 'twitter:image', 'content' => $user->iconUrl]);
if ($user->twitter != '') {
  $this->registerMetaTag(['name' => 'twitter:creator', 'content' => '@' . $user->twitter]);
}

if ($next) {
  $this->registerLinkTag(['rel' => 'next', 'href' => $next]);
}

if ($prev) {
  $this->registerLinkTag(['rel' => 'prev', 'href' => $prev]);
}

UserStatReportAsset::register($this);
?>
<div class="container">
  <h1><?= Yii::t('app-battle', '{name}\'s Battle Report', [
    'name' => Html::a(
      Html::encode($user->name),
      ['show/user', 'screen_name' => $user->screen_name],
    ),
  ]) ?></h1>

  <?= AdWidget::widget() . "\n" ?>
  <?= SnsWidget::widget() . "\n" ?>

<?php if ($next || $prev) { ?>
  <div class="row">
<?php if ($prev) { ?>
    <div class="col-xs-6"><?= Html::a(
      implode(' ', [
        Icon::prevPage(),
        Html::encode(Yii::t('app', 'Prev. Month')),
      ]),
      $prev,
      ['class' => 'btn btn-default']
    ) ?></div>
<?php } ?>
<?php if ($next) { ?>
    <div class="col-xs-6 pull-right text-right"><?= Html::a(
      implode(' ', [
        Html::encode(Yii::t('app', 'Next Month')),
        Icon::nextPage(),
      ]),
      $next,
      ['class' => 'btn btn-default']
    ) ?></div>
<?php } ?>
  </div>
<?php } ?>
<?php $lastDate = null ?>
  <?= GridView::widget([
    'layout' => '{items}',
    'options' => [
      'class' => 'table-responsive',
    ],
    'tableOptions' => [
      'class' => 'table table-striped table-condensed',
    ],
    'dataProvider' => Yii::createObject([
      'class' => ArrayDataProvider::class,
      'allModels' => $list,
      'sort' => false,
      'pagination' => false,
    ]),
    'emptyText' => Yii::t('app', 'There are no data.'),
    'columns' => [
      [
        'label' => '',
        'format' => 'raw',
        'value' => static function (ReportRow $row) use ($user): string {
          return Html::a(
            Icon::search(),
            ['show/user',
              'screen_name' => $user->screen_name,
              'filter' => [
                'lobby' => $row->lobby_key,
                'rule' => $row->rule_key,
                'map' => $row->map_key,
                'weapon' => $row->weapon_key,
                'term' => 'term',
                'term_from' => $row->date->format('Y-m-d') . ' 00:00:00',
                'term_to' => $row->date->format('Y-m-d') . ' 23:59:59',
              ],
            ]
          );
        },
      ],
      [
        'label' => Yii::t('app', 'Lobby'),
        'attribute' => 'lobby_name',
      ],
      [
        'label' => Yii::t('app', 'Mode'),
        'attribute' => 'rule_name',
      ],
      [
        'label' => Yii::t('app', 'Stage'),
        'attribute' => 'map_name',
      ],
      [
        'label' => Yii::t('app', 'Weapon'),
        'attribute' => 'weapon_name',
      ],
      [
        'label' => Yii::t('app', 'Battles'),
        'attribute' => 'battles',
        'format' => 'integer',
        'contentOptions' => static function (ReportRow $row): array {
          return [
            'class' => 'text-right',
          ];
        },
      ],
      [
        'label' => Yii::t('app-results', 'Win %'),
        'format' => ['percent', 1],
        'contentOptions' => static function (ReportRow $row): array {
          return [
            'class' => 'text-right',
          ];
        },
        'value' => static fn (ReportRow $row): ?float => $row->winRate(),
      ],
      [
        'label' => Yii::t('app-results', 'Kills'),
        'format' => ['decimal', 2],
        'contentOptions' => static function (ReportRow $row): array {
          return [
            'class' => 'text-right',
          ];
        },
        'value' => static fn (ReportRow $row): ?float => $row->killsPerBattle(),
      ],
      [
        'label' => Yii::t('app-results', 'Deaths'),
        'format' => ['decimal', 2],
        'contentOptions' => static function (ReportRow $row): array {
          return [
            'class' => 'text-right',
          ];
        },
        'value' => static fn (ReportRow $row): ?float => $row->deathsPerBattle(),
      ],
      [
        'label' => Yii::t('app-results', 'KR'),
        'format' => ['decimal', 3],
        'contentOptions' => static function (ReportRow $row): array {
          return [
            'class' => 'text-right',
          ];
        },
        'value' => static fn (ReportRow $row): ?float => $row->killRatio(),
      ],
    ],
    'beforeRow' => static function (
      ReportRow $row,
      $key,
      $index,
      GridView $widget
    ) use (&$lastDate): string {
      $date = $row->date->format('Y-m-d');
      if ($date === $lastDate) {
        return '';
      }
      $lastDate = $date;
      return Html::tag(
        'tr',
        Html::tag(
          'th',
          Html::encode(Yii::$app->formatter->asDate($row->date, 'full')),
          [
            'id' => 'date-' . $date,
            'colspan' => count($widget->columns),
          ]
        ),
        ['class' => 'row-date']
      );
    },
  ]) . "\n" ?>
</div>
