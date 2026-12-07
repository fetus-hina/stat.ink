<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\show\userStatNawabari\MapInked;
use app\actions\show\userStatNawabari\WinPctPoint;
use app\assets\InlineListAsset;
use app\assets\UserStatNawabariAsset;
use app\components\helpers\TypeHelper;
use app\components\widgets\SnsWidget;
use app\models\User;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\Controller;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 * @var list<WinPctPoint> $wp
 * @var array<string, MapInked> $inked
 */

$title = Yii::t('app-battle', '{name}\'s Battle Stats (Turf War)', ['name' => $user->name]);
$this->title = implode(' | ', [
  Yii::$app->name,
  $title,
]);
TypeHelper::instanceOf($this->context, Controller::class)->layout = 'main';
$this->registerMetaTag(['name' => 'twitter:card', 'content' => 'summary']);
$this->registerMetaTag(['name' => 'twitter:title', 'content' => $title]);
$this->registerMetaTag(['name' => 'twitter:description', 'content' => $title]);
$this->registerMetaTag(['name' => 'twitter:site', 'content' => '@stat_ink']);
$this->registerMetaTag(['name' => 'twitter:image', 'content' => $user->iconUrl]);
if (!TypeHelper::isBlank($user->twitter)) {
  $this->registerMetaTag(['name' => 'twitter:creator', 'content' => '@' . $user->twitter]);
}

UserStatNawabariAsset::register($this);
?>
<div class="container">
  <h1><?= Html::encode($title) ?></h1>

  <?= SnsWidget::widget() . "\n" ?>

  <div class="row">
    <div class="col-xs-12 col-sm-8 col-md-8 col-lg-9">
      <h2><?= Html::encode(Yii::t('app-results', 'Turf Inked')) ?></h2>
      <p><?= Html::encode(Yii::t('app', 'Excluded: Private Battles')) ?></p>
      <aside>
        <nav>
<?php InlineListAsset::register($this) ?>
          <ul class="inline-list"><?= implode('', array_map(
            static fn (MapInked $map): string => Html::tag('li', Html::a(
              Html::encode($map->name),
              sprintf('#inked-%s', $map->key),
            )),
            $inked,
          )) ?></ul>
        </nav>
      </aside>
<?php foreach ($inked as $map) { ?>
        <?= Html::tag(
          'h3',
          implode(' ', array_filter([
            Html::a(
              Html::encode($map->name),
              ['show/user',
                'screen_name' => $user->screen_name,
                'filter' => [
                  'rule' => 'nawabari',
                  'map' => $map->key,
                ],
              ],
            ),
            ($map->area ?? 0) !== 0
              ? Html::encode(sprintf('(%sp)', Yii::$app->formatter->asInteger($map->area)))
              : null,
          ], static fn (mixed $v): bool => !TypeHelper::isBlank($v))),
          ['id' => sprintf('inked-%s', $map->key)],
        ) . "\n" ?>
        <p><?= vsprintf('%s %s', [
          Html::encode(Yii::t('app-statistics', 'Average:')),
          implode(', ', array_filter([
            $map->avgInked !== null
              ? Html::encode(sprintf('%sp', Yii::$app->formatter->asDecimal($map->avgInked, 1)))
              : Html::encode(Yii::t('app', 'N/A')),
            ($map->avgInked !== null && ($map->area ?? 0) !== 0)
              ? Html::encode(Yii::$app->formatter->asPercent($map->avgInked / $map->area, 1))
              : null,
          ], static fn (mixed $v): bool => !TypeHelper::isBlank($v))),
        ]) ?></p>
        <?= Html::tag('div', '', [
          'class' => 'graph stat-inked',
          'id' => 'stat-inked-' . $map->key,
        ]) . "\n" ?>
<?php $this->registerJs(vsprintf('$(%s).turfInked(%s, %s, %s, %s);', [
  Json::encode('#stat-inked-' . $map->key),
  Json::encode($map->chartPoints()),
  Json::encode($map->stats),
  Json::encode($map->area),
  Json::encode([
    'turfInked' => Yii::t('app-results', 'Turf Inked'),
    'average' => Yii::t('app-statistics', 'Average'),
    'percentile' => Yii::t('app-show', '{lower}-{upper} percentile', [
        'lower' => 5,
        'upper' => 95,
    ]),
  ]),
])) ?>
<?php } ?>
      <hr>
      <h2 id="wp"><?= Html::encode(Yii::t('app-battle', 'Winning Percentage')) ?></h2>
      <p><?= Html::encode(Yii::t('app', 'Excluded: Private Battles')) ?></p>
      <div id="stat-wp-legend"></div>
      <div class="graph stat-wp"></div>
      <div class="graph stat-wp" data-limit="200"></div>
<?php $this->registerJs(vsprintf('$(%s).wp($(%s), %s, %s);', [
  Json::encode('.stat-wp'),
  Json::encode('#stat-wp-legend'),
  Json::encode($wp),
  Json::encode([
    'wp' => Yii::t('app-battle', 'Winning Percentage'),
    'wp20' => Yii::t('app-battle', 'Win % ({0} Battles)', [20]),
    'wp50' => Yii::t('app-battle', 'Win % ({0} Battles)', [50]),
  ]),
])) ?>
    </div>
    <div class="col-xs-12 col-sm-4 col-md-4 col-lg-3">
      <?= $this->render('//includes/user-miniinfo', ['user' => $user]) . "\n" ?>
    </div>
  </div>
</div>
