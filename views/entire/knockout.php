<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\entire\knockout\MapKnockouts;
use app\assets\EntireKnockoutAsset;
use app\assets\TableResponsiveForceAsset;
use app\components\helpers\TypeHelper;
use app\components\widgets\AdWidget;
use app\components\widgets\SnsWidget;
use statink\yii2\stages\spl1\Spl1Stage;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\Controller;
use yii\web\View;

/**
 * @var View $this
 * @var array<string, MapKnockouts> $data
 * @var array<string, string> $rules
 */

TypeHelper::instanceOf($this->context, Controller::class)->layout = 'main';

$title = Yii::t('app-entire', 'Knockout Rate');
$this->title = implode(' | ', [
  Yii::$app->name,
  $title,
]);

$this->registerMetaTag(['name' => 'twitter:card', 'content' => 'summary']);
$this->registerMetaTag(['name' => 'twitter:title', 'content' => $title]);
$this->registerMetaTag(['name' => 'twitter:description', 'content' => $title]);
$this->registerMetaTag(['name' => 'twitter:site', 'content' => '@stat_ink']);

TableResponsiveForceAsset::register($this);
EntireKnockoutAsset::register($this);

$this->registerCss(Html::renderCss([
  'table' => [
    'min-width' => sprintf('%dpx', 220 * (count($rules) + 1)),
  ],
  'th,td' => [
    'width' => sprintf('%.f%%', 100 / (count($rules) + 1)),
  ],
]));

$ruleTotal = static function (string $ruleKey) use ($data): ?array {
  $b = 0;
  $k = 0;
  foreach ($data as $map) {
    if ($tmp = $map->rules[$ruleKey] ?? null) {
      $b += $tmp->battles;
      $k += $tmp->knockouts;
    }
  }
  if ($b < 1) {
    return null;
  }

  return [
    'battle' => $b,
    'ko' => $k,
  ];
}
?>
<div class="container">
  <h1><?= Html::encode($title) ?></h1>

  <?= AdWidget::widget() . "\n" ?>
  <?= SnsWidget::widget() . "\n" ?>

  <aside>
    <nav>
      <?= $this->render('knockout/version-tabs', ['version' => 1]) . "\n" ?>
    </nav>
  </aside>

  <p><?= Html::encode(Yii::t('app', 'Excluded: Private Battles')) ?></p>

  <div class="table-responsive table-responsive-force">
    <table class="table table-condensed graph-container">
      <thead>
        <tr>
          <th></th>
<?php foreach ($rules as $ruleKey => $ruleName) { ?>
          <th><?= Html::encode($ruleName) ?></th>
<?php } ?>
        </tr>
      </thead>
      <tbody>
        <tr>
          <th><?= $this->render('knockout/legends') ?></th>
<?php foreach ($rules as $ruleKey => $ruleName) { ?>
          <td><?php
            if ($json = $ruleTotal($ruleKey)) {
              echo Html::tag('div', '', [
                'class' => 'pie-flot-container',
                'data' => [
                  'json' => Json::encode($json),
                ],
              ]);
            }
          ?></td>
<?php } ?>
        </tr>
<?php foreach ($data as $_) { ?>
<?php $map = $_->map ?>
        <tr>
          <th scope="row"><?php
            echo Html::encode($map->name) . '<br>';
            echo Spl1Stage::img('daytime', $map->key, ['class' => 'map-image']);
          ?></th>
<?php foreach ($rules as $ruleKey => $ruleName) { ?>
          <td><?php
            $tmp = $_->rules[$ruleKey] ?? null;
            if ($tmp && $tmp->battles > 0) {
              echo Html::tag('div', '', [
                'class' => 'pie-flot-container',
                'data' => [
                  'json' => Json::encode([
                    'battle' => $tmp->battles,
                    'ko' => $tmp->knockouts,
                  ]),
                ],
              ]);
            }
          ?></td>
<?php } ?>
        </tr>
<?php } ?>
      </tbody>
    </table>
  </div>
</div>
