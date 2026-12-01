<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\entire\weapons\GroupStats;
use app\actions\entire\weapons\RuleStats;
use app\actions\entire\weapons\UserWeapon;
use app\actions\entire\weapons\WeaponEntry;
use app\assets\InlineListAsset;
use app\components\helpers\TypeHelper;
use app\components\widgets\AdWidget;
use app\components\widgets\FA;
use app\components\widgets\SnsWidget;
use statink\yii2\sortableTable\SortableTableAsset;
use yii\bootstrap\Nav;
use yii\bootstrap\Progress;
use yii\data\ArrayDataProvider;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\Controller;
use yii\web\View;

/**
 * @var View $this
 * @var list<RuleStats> $entire
 * @var list<UserWeapon> $users
 */

TypeHelper::instanceOf($this->context, Controller::class)->layout = 'main';

$title = Yii::t('app', 'Weapons');
$this->title = implode(' | ', [
    Yii::$app->name,
    $title,
]);

$this->registerMetaTag(['name' => 'twitter:card', 'content' => 'summary']);
$this->registerMetaTag(['name' => 'twitter:title', 'content' => $title]);
$this->registerMetaTag(['name' => 'twitter:description', 'content' => $title]);
$this->registerMetaTag(['name' => 'twitter:site', 'content' => '@stat_ink']);
?>
<div class="container">
  <h1><?= Html::encode($title) ?></h1>

  <?= AdWidget::widget() . "\n" ?>
  <?= SnsWidget::widget() . "\n" ?>

  <aside>
    <nav>
      <ul class="nav nav-tabs" aria-role="navigation">
        <li><?= Html::a(Html::encode(Yii::t('app', 'Splatoon 3')), ['entire/weapons3']) ?></li>
        <li><?= Html::a(Html::encode(Yii::t('app', 'Splatoon 2')), ['entire/weapons2']) ?></li>
        <li class="active"><a><?= Html::encode(Yii::t('app', 'Splatoon')) ?></a></li>
      </ul>
    </nav>
  </aside>

  <h2><?= Html::encode(Yii::t('app', 'Weapons')) ?></h2>
  <p><?= Html::encode(
    Yii::t(
      'app-entire',
      'Excluded: The uploader, All players (Private Battle), Uploader\'s teammates (Squad Battle or Splatfest Battle)'
    )
  ) ?></p>
  <p><?= Html::encode(
    Yii::t(
      'app-entire',
      '* This exclusion is an attempt to minimize overcounting in weapon usage statistics.'
    )
  ) ?></p>
  
<?php InlineListAsset::register($this) ?>
  <nav><ul class="inline-list"><?= implode('', array_map(
    function (RuleStats $rule): string {
      return Html::tag(
        'li',
        Html::a(
          Html::encode($rule->name),
          ['entire/weapons', '#' => sprintf('weapon-%s', $rule->key)]
        )
      );
    },
    $entire
  )) ?></ul></nav>

  <h3 id="trends"><?= Html::encode(Yii::t('app', 'Trends')) ?></h3>
  <p><?= Html::a(
    implode(' ', [
      (string)FA::fas('exchange-alt')->fw(),
      Html::encode(Yii::t('app-entire', 'Compare number of uses')),
    ]),
    ['entire/weapons-use'],
    ['class' => 'btn btn-default']
  ) ?></p>

<?php foreach ($entire as $rule) { ?>
<?php if ($rule->data->battle_count > 0) { ?>
  <?= Html::tag('h3', Html::encode($rule->name), [
    'id' => sprintf('weapon-%s', $rule->key),
  ]) . "\n" ?>
  <p><?= Html::encode(implode(', ', [
    vsprintf('%s %s', [
      Yii::t('app-entire', 'Battles:'),
      Yii::$app->formatter->asDecimal((int)$rule->data->battle_count),
    ]),
    vsprintf('%s %s', [
      Yii::t('app-entire', 'Players:'),
      Yii::$app->formatter->asDecimal((int)$rule->data->player_count),
    ]),
  ])) ?></p>
<?php SortableTableAsset::register($this) ?>
  <?= GridView::widget([
    'dataProvider' => Yii::createObject([
      'class' => ArrayDataProvider::class,
      'allModels' => $rule->data->weapons,
      'sort' => false,
      'pagination' => false,
    ]),
    'layout' => '{items}',
    'options' => [
      'class' => 'table-responsive',
    ],
    'tableOptions' => [
      'class' => 'table table-striped table-condensed table-sortable',
    ],
    'columns' => array_filter([
      [
        'label' => Yii::t('app', 'Weapon'), // {{{
        'headerOptions' => ['data-sort' => 'string'],
        'contentOptions' => function (WeaponEntry $w): array {
          return ['data-sort-value' => $w->name];
        },
        'format' => 'raw',
        'value' => function (WeaponEntry $w) use ($rule): string {
          return Html::a(
            Html::encode($w->name),
            ['entire/weapon', 'weapon' => $w->key, 'rule' => $rule->key],
            [
              'class' => 'auto-tooltip',
              'title' => implode(' / ', [
                implode('', [
                  Yii::t('app', 'Sub:'),
                  $w->subweapon->name,
                ]),
                implode('', [
                  Yii::t('app', 'Special:'),
                  $w->special->name,
                ]),
              ]),
            ]
          );
        },
        // }}}
      ],
      [
        // Players {{{
        'label' => implode(' ', [
          Html::encode(Yii::t('app', 'Players')),
          Html::tag('span', (string)FA::fas('angle-down'), ['class' => 'arrow']),
        ]),
        'encodeLabel' => false,
        'headerOptions' => ['data-sort' => 'int'],
        'contentOptions' => function (WeaponEntry $w): array {
          return [
            'class' => 'text-right',
            'data-sort-value' => (string)(int)$w->count,
          ];
        },
        'format' => 'raw',
        'value' => function (WeaponEntry $w) use ($rule): string {
          if ($w->count < 1) {
            return Yii::$app->formatter->asInteger(0);
          }
          
          return Html::tag('span', Yii::$app->formatter->asInteger($w->count), [
            'class' => 'auto-tooltip',
            'title' => Yii::$app->formatter->asPercent($w->count / $rule->data->player_count, 2),
          ]);
        },
        // }}}
      ],
      [
        'label' => Yii::t('app-results', 'Avg Kills'), // {{{
        'headerOptions' => ['data-sort' => 'float'],
        'contentOptions' => function (WeaponEntry $w): array {
          return [
            'class' => 'text-right',
            'data-sort-value' => (string)(float)$w->avg_kill,
          ];
        },
        'format' => ['decimal', 2],
        'attribute' => 'avg_kill',
        // }}}
      ],
      [
        'label' => Yii::t('app-results', 'Avg Deaths'), // {{{
        'headerOptions' => ['data-sort' => 'float'],
        'contentOptions' => function (WeaponEntry $w): array {
          return [
            'class' => 'text-right',
            'data-sort-value' => (string)(float)$w->avg_death,
          ];
        },
        'format' => ['decimal', 2],
        'attribute' => 'avg_death',
        // }}}
      ],
      [
        'label' => Yii::t('app-results', 'Avg KR'), // {{{
        'headerOptions' => ['data-sort' => 'float'],
        'contentOptions' => function (WeaponEntry $w): array {
          return [
            'class' => 'text-right',
            'data-sort-value' => $w->kr,
          ];
        },
        'format' => ['decimal', 2],
        'attribute' => 'kr',
        // }}}
      ],
      $rule->key === 'nawabari'
        ? [
          'label' => Yii::t('app-results', 'Avg Inked'), // {{{
          'headerOptions' => ['data-sort' => 'float'],
          'contentOptions' => function (WeaponEntry $w): array {
            return [
              'class' => 'text-right',
              'data-sort-value' => $w->avg_inked,
            ];
          },
          'format' => ['decimal', 1],
          'attribute' => 'avg_inked',
          // }}}
        ]
        : null,
      [
        'label' => Yii::t('app-results', 'Win %'), // {{{
        'headerOptions' => ['data-sort' => 'float'],
        'contentOptions' => function (WeaponEntry $w): array {
          return [
            'class' => 'text-right',
            'data-sort-value' => $w->wp,
          ];
        },
        'format' => ['percent', 2],
        'attribute' => 'wp',
        // }}}
      ],
    ]),
  ]) . "\n" ?>
  <?= GridView::widget([
    'dataProvider' => Yii::createObject([
      'class' => ArrayDataProvider::class,
      'allModels' => $rule->sub,
      'sort' => false,
      'pagination' => false,
    ]),
    'layout' => '{items}',
    'options' => [
      'class' => 'table-responsive',
    ],
    'tableOptions' => [
      'class' => 'table table-striped table-condensed table-sortable',
      'id' => sprintf('sub-%s', $rule->key),
    ],
    'columns' => [
      [
        'label' => Yii::t('app', 'Sub Weapon'), // {{{
        'headerOptions' => ['data-sort' => 'string'],
        'attribute' => 'name',
        // }}}
      ],
      [
        // Players {{{
        'label' => implode(' ', [
          Html::encode(Yii::t('app', 'Players')),
          Html::tag('span', (string)FA::fas('angle-down'), ['class' => 'arrow']),
        ]),
        'encodeLabel' => false,
        'headerOptions' => ['data-sort' => 'int'],
        'contentOptions' => function (GroupStats $w): array {
          return [
            'class' => 'text-right',
            'data-sort-value' => (string)(int)$w->count,
          ];
        },
        'format' => 'raw',
        'value' => function (GroupStats $w) use ($rule): string {
          if ($w->count < 1) {
            return Yii::$app->formatter->asInteger(0);
          }
          
          return Html::tag('span', Yii::$app->formatter->asInteger($w->count), [
            'class' => 'auto-tooltip',
            'title' => Yii::$app->formatter->asPercent($w->count / $rule->data->player_count, 2),
          ]);
        },
        // }}}
      ],
      [
        'label' => Yii::t('app-results', 'Avg Kills'), // {{{
        'headerOptions' => ['data-sort' => 'float'],
        'contentOptions' => function (GroupStats $w): array {
          return [
            'class' => 'text-right',
            'data-sort-value' => (string)(float)$w->avg_kill,
          ];
        },
        'format' => ['decimal', 2],
        'attribute' => 'avg_kill',
        // }}}
      ],
      [
        'label' => Yii::t('app-results', 'Avg Deaths'), // {{{
        'headerOptions' => ['data-sort' => 'float'],
        'contentOptions' => function (GroupStats $w): array {
          return [
            'class' => 'text-right',
            'data-sort-value' => (string)(float)$w->avg_death,
          ];
        },
        'format' => ['decimal', 2],
        'attribute' => 'avg_death',
        // }}}
      ],
      [
        'label' => Yii::t('app-results', 'Avg KR'), // {{{
        'headerOptions' => ['data-sort' => 'float'],
        'contentOptions' => function (GroupStats $w): array {
          return [
            'class' => 'text-right',
            'data-sort-value' => $w->kr,
          ];
        },
        'format' => ['decimal', 2],
        'attribute' => 'kr',
        // }}}
      ],
      [
        'label' => Yii::t('app-results', 'Win %'), // {{{
        'headerOptions' => ['data-sort' => 'float'],
        'contentOptions' => function (GroupStats $w): array {
          return [
            'class' => 'text-right',
            'data-sort-value' => $w->wp,
          ];
        },
        'format' => ['percent', 2],
        'attribute' => 'wp',
        // }}}
      ],
      [
        'label' => Yii::t('app-entire', 'Encounter Ratio'), // {{{
        'headerOptions' => ['data-sort' => 'float'],
        'contentOptions' => function (GroupStats $w): array {
          return [
            'class' => 'text-right',
            'data-sort-value' => $w->encounter_4,
          ];
        },
        'format' => ['percent', 2],
        'attribute' => 'encounter_4',
        // }}}
      ],
    ],
  ]) . "\n" ?>
  <?= GridView::widget([
    'dataProvider' => Yii::createObject([
      'class' => ArrayDataProvider::class,
      'allModels' => $rule->special,
      'sort' => false,
      'pagination' => false,
    ]),
    'layout' => '{items}',
    'options' => [
      'class' => 'table-responsive',
    ],
    'tableOptions' => [
      'class' => 'table table-striped table-condensed table-sortable',
      'id' => sprintf('special-%s', $rule->key),
    ],
    'columns' => [
      [
        'label' => Yii::t('app', 'Special'), // {{{
        'headerOptions' => ['data-sort' => 'string'],
        'attribute' => 'name',
        // }}}
      ],
      [
        // Players {{{
        'label' => implode(' ', [
          Html::encode(Yii::t('app', 'Players')),
          Html::tag('span', (string)FA::fas('angle-down'), ['class' => 'arrow']),
        ]),
        'encodeLabel' => false,
        'headerOptions' => ['data-sort' => 'int'],
        'contentOptions' => function (GroupStats $w): array {
          return [
            'class' => 'text-right',
            'data-sort-value' => (string)(int)$w->count,
          ];
        },
        'format' => 'raw',
        'value' => function (GroupStats $w) use ($rule): string {
          if ($w->count < 1) {
            return Yii::$app->formatter->asInteger(0);
          }
          
          return Html::tag('span', Yii::$app->formatter->asInteger($w->count), [
            'class' => 'auto-tooltip',
            'title' => Yii::$app->formatter->asPercent($w->count / $rule->data->player_count, 2),
          ]);
        },
        // }}}
      ],
      [
        'label' => Yii::t('app-results', 'Avg Kills'), // {{{
        'headerOptions' => ['data-sort' => 'float'],
        'contentOptions' => function (GroupStats $w): array {
          return [
            'class' => 'text-right',
            'data-sort-value' => (string)(float)$w->avg_kill,
          ];
        },
        'format' => ['decimal', 2],
        'attribute' => 'avg_kill',
        // }}}
      ],
      [
        'label' => Yii::t('app-results', 'Avg Deaths'), // {{{
        'headerOptions' => ['data-sort' => 'float'],
        'contentOptions' => function (GroupStats $w): array {
          return [
            'class' => 'text-right',
            'data-sort-value' => (string)(float)$w->avg_death,
          ];
        },
        'format' => ['decimal', 2],
        'attribute' => 'avg_death',
        // }}}
      ],
      [
        'label' => Yii::t('app-results', 'Avg KR'), // {{{
        'headerOptions' => ['data-sort' => 'float'],
        'contentOptions' => function (GroupStats $w): array {
          return [
            'class' => 'text-right',
            'data-sort-value' => $w->kr,
          ];
        },
        'format' => ['decimal', 2],
        'attribute' => 'kr',
        // }}}
      ],
      [
        'label' => Yii::t('app-results', 'Win %'), // {{{
        'headerOptions' => ['data-sort' => 'float'],
        'contentOptions' => function (GroupStats $w): array {
          return [
            'class' => 'text-right',
            'data-sort-value' => $w->wp,
          ];
        },
        'format' => ['percent', 2],
        'attribute' => 'wp',
        // }}}
      ],
      [
        'label' => Yii::t('app-entire', 'Encounter Ratio'), // {{{
        'headerOptions' => ['data-sort' => 'float'],
        'contentOptions' => function (GroupStats $w): array {
          return [
            'class' => 'text-right',
            'data-sort-value' => $w->encounter_4,
          ];
        },
        'format' => ['percent', 2],
        'attribute' => 'encounter_4',
        // }}}
      ],
    ],
  ]) . "\n" ?>
<?php } ?>
<?php } ?>

  <h2><?= Html::encode(
    Yii::t('app-entire', 'Favorite Weapons of This Site Member')
  ) ?></h2>
<?php $_max = max(0, ...array_map(
  function (UserWeapon $a): int {
    return $a->user_count;
  },
  $users
)) ?>
  <?= GridView::widget([
    'dataProvider' => Yii::createObject([
      'class' => ArrayDataProvider::class,
      'allModels' => $users,
      'sort' => false,
      'pagination' => false,
    ]),
    'layout' => '{items}',
    'options' => [
      'class' => 'table-responsive',
    ],
    'tableOptions' => [
      'class' => 'table table-striped table-condensed',
    ],
    'columns' => [
      [
        'label' => Yii::t('app', 'Weapon'),
        'value' => function (UserWeapon $row): string {
          return Yii::t('app-weapon', $row->weapon->name ?? '?');
        }
      ],
      [
        'label' => Yii::t('app', 'Users'),
        'format' => 'raw',
        'value' => function (UserWeapon $row) use ($_max): string {
          return Progress::widget([
            'percent' => 100 * $row->user_count / $_max,
            'label' => Yii::$app->formatter->asInteger($row->user_count),
          ]);
        },
      ],
    ],
  ]) . "\n" ?>
</div>
