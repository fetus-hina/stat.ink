<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\entire\KeyName;
use app\actions\entire\weapons2\Distribution;
use app\assets\EntireWeapon2Asset;
use app\components\helpers\TypeHelper;
use app\components\widgets\AdWidget;
use app\components\widgets\FA;
use app\components\widgets\SnsWidget;
use app\components\widgets\WinLoseLegend;
use app\models\RankGroup2;
use app\models\Rule2;
use app\models\SplatoonVersion2;
use app\models\StatWeapon2UseCountPerWeek;
use app\models\Weapon2;
use app\models\Weapon2StageFilterForm;
use app\models\WeaponCategory2;
use statink\yii2\stages\spl2\Spl2Stage;
use yii\bootstrap\ActiveForm;
use yii\data\ArrayDataProvider;
use yii\db\ActiveQuery;
use yii\grid\GridView;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\View;

function calcError(int $battles, int $wins): ?float
{
  if ($battles < 1 || $wins < 0) {
    return null;
  }

  // ref. http://lfics81.techblog.jp/archives/2982884.html
  $winRate = $wins / $battles;
  $s = sqrt(($battles / ($battles - 1.5)) * $winRate * (1.0 - $winRate));
  return $s / sqrt($battles) * 100.0;
}

/**
 * @var Rule2 $rule
 * @var View $this
 * @var Weapon2 $weapon
 * @var Weapon2StageFilterForm $stageFilter
 * @var array<string, Distribution> $assists
 * @var array<string, Distribution> $deaths
 * @var array<string, Distribution> $kills
 * @var array<string, Distribution> $specials
 * @var array<string, array{win: int, lose: int}> $winRate
 * @var array<string, string> $maps
 */

EntireWeapon2Asset::register($this);

$weaponName = Yii::t('app-weapon2', $weapon->name);
$ruleName = Yii::t('app-rule2', $rule->name);

$title = implode(' | ', [
  Yii::$app->name,
  Yii::t('app', 'Weapon'),
  $weaponName,
  $ruleName,
]);
$this->title = $title;

$this->registerMetaTag(['name' => 'twitter:card', 'content' => 'summary']);
$this->registerMetaTag(['name' => 'twitter:title', 'content' => $title]);
$this->registerMetaTag(['name' => 'twitter:description', 'content' => $title]);
$this->registerMetaTag(['name' => 'twitter:site', 'content' => '@stat_ink']);

$this->registerCss(implode('', [
  '.graph{height:300px}',
  '.pie-flot-container{height:200px}',
  '.pie-flot-container .error{display:none}',
  '.bar-flot-container{min-width:150px}',
  '.graph-container thead tr:nth-child(1) th{width:17%;min-width:100px}',
  '.graph-container thead tr:nth-child(1) th:nth-child(1){width:15%;min-width:80px}',
]));
?>
<div class="container">
  <h1>
    <?= implode(' - ', [
      Html::encode($weaponName),
      Html::encode($ruleName),
    ]) . "\n" ?>
  </h1>

  <?= AdWidget::widget() . "\n" ?>
  <?= SnsWidget::widget() . "\n" ?>

  <p class="form-inline">
<?php $query = WeaponCategory2::find()
  ->with([
    'weaponTypes' => function (ActiveQuery $q) {
      $q->orderBy(['id' => SORT_ASC]);
    },
    'weaponTypes.weapons'
  ])
  ->orderBy(['id' => SORT_ASC]);
?>
    <?= Html::dropDownList(
      false,
      $weapon->key,
      (function () use ($query): array {
        // {{{
        $ret = [];
        foreach ($query->all() as $category) {
          foreach ($category->weaponTypes as $type) {
            $name = ($category->name === $type->name)
              ? Yii::t('app-weapon2', $category->name)
              : implode(' > ', [
                Yii::t('app-weapon2', $category->name),
                Yii::t('app-weapon2', $type->name),
              ]);
            $weapons = [];
            foreach ($type->weapons as $typeWeapon) {
              $weapons[$typeWeapon->key] = Yii::t('app-weapon2', $typeWeapon->name);
            }
            uasort($weapons, strnatcasecmp(...));
            $ret[$name] = $weapons;
          }
        }
        return $ret;
        // }}}
      })(),
      [
        'id' => 'change-weapon',
        'class' => 'form-control',
        'data' => [
          'url' => Url::to(['weapon2', 'rule' => $rule->key, 'weapon' => 'WEAPON_KEY'], true),
        ],
      ]
    ). "\n" ?>
  </p>

  <p>
    <?= implode(
      ' | ',
      array_map(
        function (Rule2 $tmp) use ($rule, $weapon): string {
          return ($tmp->key === $rule->key)
            ? Html::encode(Yii::t('app-rule2', $tmp->name))
            : Html::a(
              Html::encode(Yii::t('app-rule2', $tmp->name)),
              ['weapon2', 'weapon' => $weapon->key, 'rule' => $tmp->key]
            );
        },
        Rule2::find()->orderBy(['id' => SORT_ASC])->all()
      )
    ) . "\n" ?>
  </p>
  
  <?= Html::tag(
    'h2',
    Html::encode(Yii::t('app-rule2', $rule->name)),
    ['id' => $rule->key]
  ) . "\n" ?>
  <h3>
    <?= Html::encode(Yii::t('app-entire', 'Use % and Win %')) . "\n" ?>
  </h3>
  <p>
    <?= Html::a(
      implode('', [
        FA::fas('exchange-alt')->fw(),
        Html::encode(Yii::t('app-entire', 'Compare number of uses')),
      ]),
      ['weapons2-use',
        'cmp' => [
          'weapon1' => $weapon->key,
          'rule1' => 'nawabari',
          'weapon2' => $weapon->key,
          'rule2' => 'area',
          'weapon3' => $weapon->key,
          'rule3' => 'yagura',
          'weapon4' => $weapon->key,
          'rule4' => 'hoko',
          'weapon5' => $weapon->key,
          'rule5' => 'asari',
          'weapon6' => $weapon->key,
          'rule6' => '@gachi',
        ],
      ],
      ['class' => 'btn btn-default', 'disabled' => true]
    ) . "\n" ?>
  </p>
  <?= Html::tag(
    'div',
    '',
    [
      'class' => 'graph stat-use-pct',
      'data' => [
        'label-use-pct' => Yii::t('app-entire', 'Use %'),
        'label-win-pct' => Yii::t('app-results', 'Win %'),
      ],
    ]
  ) . "\n"
  ?>
<?php
$sum = function (string $column) use ($weapon): string {
    return sprintf(
        'SUM(CASE %s ELSE 0 END)',
        sprintf(
            'WHEN [[weapon_id]] = %d THEN [[%s]]',
            $weapon->id,
            $column
        )
    );
};
$q = StatWeapon2UseCountPerWeek::find()
    ->andWhere(['and',
        ['rule_id' => $rule->id],
        ['or',
            ['>', 'isoyear', 2017],
            ['and',
                ['=', 'isoyear', 2017],
                ['>', 'isoweek', 31],
            ],
        ],
    ])
    ->select([
        'isoyear',
        'isoweek',
        'total_battles' => 'SUM([[battles]])',
        'weapon_battles' => $sum('battles'),
        'weapon_wins' => $sum('wins'),
        'kills' => $sum('kills_with_time'),
        'deaths' => $sum('deaths_with_time'),
        'kd_time' => $sum('kd_time_seconds'),
        'specials' => $sum('specials_with_time'),
        'sp_time' => $sum('specials_time_seconds'),
        'inked' => $sum('inked_with_time'),
        'inked_time' => $sum('inked_time_seconds'),
    ])
    ->groupBy('[[isoyear]], [[isoweek]]')
    ->orderBy('[[isoyear]], [[isoweek]]');
$normalizedSeconds = ($rule->key == 'nawabari' ? 3 : 5) * 60;
?>
  <?= Html::tag(
    'script',
    Json::encode(array_map(
      function (mixed $row) use ($normalizedSeconds): array {
        // The columns are sums of integers
        $row = array_map(TypeHelper::int(...), TypeHelper::array($row));
        return [
          'date' => new DateTimeImmutable()
            ->setTimeZone(new DateTimeZone(Yii::$app->timeZone))
            ->setISODate($row['isoyear'], $row['isoweek'])
            ->format('Y-m-d'),
          'use_pct' => ($row['total_battles'] > 0)
            ? $row['weapon_battles'] * 100 / $row['total_battles']
            : null,
          'win_pct' => ($row['weapon_battles'] > 0)
            ? $row['weapon_wins'] * 100 / $row['weapon_battles']
            : null,
          'win_pct_err' => ($row['weapon_battles'] > 0)
            ? calcError($row['weapon_battles'], $row['weapon_wins'])
            : null,
          'kills' => ($row['kd_time'] > 0)
            ? $row['kills'] * $normalizedSeconds / $row['kd_time']
            : null,
          'deaths' => ($row['kd_time'] > 0)
            ? $row['deaths'] * $normalizedSeconds / $row['kd_time']
            : null,
          'specials' => ($row['sp_time'] > 0)
            ? $row['specials'] * $normalizedSeconds / $row['sp_time']
            : null,
          'inked' => ($row['inked_time'] > 0)
            ? $row['inked'] * $normalizedSeconds / $row['inked_time']
            : null,
        ];
      },
      $q->createCommand()->queryAll()
    )),
    ['id' => 'weekly-json', 'type' => 'application/json']
  ) . "\n" ?>
  <h3>
    <?= Html::encode(Yii::t('app', 'Stats')) . "\n" ?>
  </h3>
  <?= Html::tag(
    'div',
    '',
    [
      'class' => 'graph stat-kd-sp-inked',
      'data' => [
        'label-inked' => Yii::t('app-results', 'Avg Inked'),
        'label-kills' => Yii::t('app-results', 'Avg Kills'),
        'label-deaths' => Yii::t('app-results', 'Avg Deaths'),
        'label-specials' => Yii::t('app-results', 'Avg Specials'),
      ],
    ]
  ) . "\n"
  ?>
<?php if ($rule->key !== 'nawabari') { ?>
  <p>
    <?= Html::encode(Yii::t('app-entire', 'This data was totaled after normalization to 5 minute intervals for each battle.')) . "\n" ?>
  </p>
  <p>
    <?= Html::encode(Yii::t('app-entire', 'Earlier Turf-Inked data is currently wrong. It will be fixed in the near future.')); ?>
    <?= Html::a(
      Html::encode(Yii::t('app', 'Details')),
      'https://github.com/hymm/squid-tracks/issues/48'
    ) . "\n" ?>
  </p>
<?php } ?>

  <h2 id="stages">
    <?= Html::encode(Yii::t('app', 'Stages')) . "\n" ?>
  </h2>
  <?php $_form = ActiveForm::begin([
    'id' => 'stage-filter-form',
    'action' => ['entire/weapon2',
      'weapon' => $weapon->key,
      'rule' => $rule->key,
      '#' => 'stages',
    ],
    'method' => 'GET',
    'enableClientValidation' => false,
    'options' => [
      'class' => 'form-inline',
    ],
  ]); echo "\n" ?>
<?php if ($rule->key !== 'nawabari') { ?>
    <?= $_form->field($stageFilter, 'rank')
      ->label(false)
      ->dropDownList(array_merge(
        ['' => Yii::t('app-rank2', 'Any Rank')],
        ArrayHelper::map(
          RankGroup2::find()->orderBy(['rank' => SORT_DESC])->asArray()->all(),
          'key',
          function (array $group): string {
            return Yii::t('app-rank2', TypeHelper::string($group['name']));
          }
        )
      )) . "\n"
    ?>
<?php } ?>
    <?= $_form->field($stageFilter, 'version')
      ->label(false)
      ->dropDownList(array_merge(
        ['' => Yii::t('app-version2', 'Any Version')],
        (function () {
          $list = ArrayHelper::map(
            SplatoonVersion2::find()->asArray()->all(),
            'tag',
            function (array $version): string {
              return Yii::t('app-version2', TypeHelper::string($version['name']));
            }
          );
          uksort($list, function (string $a, string $b): int {
            return version_compare($b, $a);
          });
          return $list;
        })()
      )) . "\n"
    ?>
  <?php ActiveForm::end(); echo "\n" ?>
<?php $this->registerJs('(function($){"use strict";$(function(){$("#stage-filter-form select").change(function(){$("#stage-filter-form").submit()})})})(jQuery);'); ?>

  <?= WinLoseLegend::widget() . "\n" ?>

  <div class="table-responsive table-responsive-force">
<?php $_dataColumn = function (string $label, string $type, array $data): array {
  return [
    'label' => Html::encode($label),
    'format' => 'raw',
    'value' => function (KeyName $map) use ($type, $data): string {
      $dist = $data[$map->key] ?? null;
      if (!$dist instanceof Distribution) {
        return '';
      }

      $battles = $dist->battles();
      $additional = [];
      if ($battles > 0) {
        $additional[Yii::t('app-statistics', 'Average')] = $dist->average();
        $additional[Yii::t('app-statistics', 'Minimum')] = $dist->min();
        if ($battles > 4) {
          $additional['Q 1/4'] = $dist->quantile((int)round($battles / 4));
          $additional[Yii::t('app-statistics', 'Median')] = $dist->quantile((int)round($battles / 2));
          $additional['Q 3/4'] = $dist->quantile((int)round(3 * $battles / 4));
        }
        $additional[Yii::t('app-statistics', 'Maximum')] = $dist->max();
        $additional['σ'] = $dist->stddev();
      }

      return implode('', [
        Html::tag('div', '', [
          'class' => 'bar-flot-container',
          'data' => [
            'type' => $type,
            'json' => Json::encode($dist->rows),
          ],
        ]),
        Html::tag('div', implode('<br>', array_filter(array_map(
          function (string $key, int|float|null $value): ?string {
            if ($value === null || is_nan($value)) {
              return null;
            }
            if (is_int($value)) {
              $value = Yii::$app->formatter->asInteger($value);
            } else {
              $value = Yii::$app->formatter->asDecimal($value, 2);
            }
            return Html::encode(sprintf('%s: %s', $key, $value));
          },
          array_keys($additional),
          array_values($additional)
        )))),
      ]);
    },
    'headerOptions' => ['data' => ['sort' => 'float']],
    'contentOptions' => function (KeyName $map) use ($data): array {
      $dist = $data[$map->key] ?? null;
      if (!$dist instanceof Distribution) {
        return ['data' => ['sort-value' => '-1.0']];
      }
      $battles = $dist->battles();
      return ['data' => [
        'sort-value' => sprintf('%f', $battles > 0 ? ($dist->total() / $battles) : -0.1),
      ]];
    },
  ];
} ?>
    <?= GridView::widget([
      'dataProvider' => new ArrayDataProvider([
        'allModels' => array_map(
          fn (string $key, string $name): KeyName => new KeyName($key, $name),
          array_keys($maps),
          array_values($maps)
        ),
        'sort' => false,
        'pagination' => false,
      ]),
      'tableOptions' => [
        'class' => 'table table-striped table-condensed table-sortable graph-container',
      ],
      'summary' => '',
      'columns' => [
        [
          'label' => Html::encode(Yii::t('app', 'Stage')), // {{{
          'format' => 'raw',
          'value' => function (KeyName $map): string {
            return implode('<br>', [
              Html::tag('strong', Html::encode($map->name)),
              Spl2Stage::img('daytime', $map->key, ['style' => [
                'max-width' => '100%',
              ]]),
            ]);
          },
          'headerOptions' => ['data' => ['sort' => 'int']],
          'contentOptions' => function ($model, $key, $index, $column): array {
            return ['data' => [
              'sort-value' => $index,
            ]];
          },
          // }}}
        ],
        [
          'label' => Html::encode(Yii::t('app-results', 'Win %')), // {{{
          'format' => 'raw',
          'value' => function (KeyName $map) use ($winRate): string {
            if (!isset($winRate[$map->key])) {
              return '';
            }
            return Html::tag('div', '', [
              'class' => 'pie-flot-container',
              'data' => [
                'json' => Json::encode($winRate[$map->key]),
              ],
            ]);
          },
          'headerOptions' => ['data' => ['sort' => 'float']],
          'contentOptions' => function (KeyName $map) use ($winRate): array {
            $data = $winRate[$map->key] ?? null;
            if (!$data || $data['win'] + $data['lose'] < 1) {
              return ['data' => ['sort-value' => '-1.0']];
            }
            return ['data' => [
              'sort-value' => sprintf('%f', ($data['win'] * 100.0 / ($data['win'] + $data['lose']))),
            ]];
          },
          // }}}
        ],
        $_dataColumn(Yii::t('app-results', 'Kills'), 'kill', $kills),
        $_dataColumn(Yii::t('app-results', 'Deaths'), 'death', $deaths),
        $_dataColumn(Yii::t('app-results', 'Specials'), 'special', $specials),
        $_dataColumn(Yii::t('app-results', 'Assist'), 'assist', $assists),
      ],
    ]) . "\n" ?>
  </div>
</div>
