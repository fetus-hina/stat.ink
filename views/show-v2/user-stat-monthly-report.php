<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\show\v2\userStatMonthlyReport\WinLose;
use app\assets\UserStat2MonthlyReportAsset;
use app\components\helpers\TypeHelper;
use app\components\widgets\Icon;
use app\components\widgets\SnsWidget;
use app\models\User;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 * @var array<string, WinLose> $abstract
 * @var array<string, array{key: string, rules: array<string, array{key: string, name: string, maps: array<string, array{key: string, name: string, battles: int, wins: int}>}>}> $rulesAndStages
 * @var int $month
 * @var int $year
 * @var string|null $next
 * @var string|null $prev
 */

$title = Yii::t('app-show-v2', "{name}'s Monthly Report - {date}", [
  'name' => $user->name,
  'date' => Yii::$app->formatter->asDate(
    sprintf('%d-%02d', $year, $month),
    Yii::t('app', 'MMMM y'),
  ),
]);
$this->title = Yii::$app->name . ' | ' . $title;

$this->registerMetaTag(['name' => 'twitter:card', 'content' => 'summary']);
$this->registerMetaTag(['name' => 'twitter:title', 'content' => $title]);
$this->registerMetaTag(['name' => 'twitter:description', 'content' => $title]);
$this->registerMetaTag(['name' => 'twitter:site', 'content' => '@stat_ink']);
$this->registerMetaTag(['name' => 'twitter:image', 'content' => $user->getIconUrl()]);
if (!TypeHelper::isBlank($user->twitter)) {
  $this->registerMetaTag(['name' => 'twitter:creator', 'content' => '@' . $user->twitter]);
}
if (!TypeHelper::isBlank($next)) {
  $this->registerLinkTag(['rel' => 'next', 'href' => $next]);
}
if (!TypeHelper::isBlank($prev)) {
  $this->registerLinkTag(['rel' => 'prev', 'href' => $prev]);
}

UserStat2MonthlyReportAsset::register($this);

$modes = [
    'nawabari' => [
        'name' => 'Turf War',
        'details' => null,
    ],
    'gachi' => [
        'name' => 'Ranked Battle',
        'details' => null,
    ],
    'league' => [
        'name' => 'League Battle',
        'details' => [
            'league2' => 'League Battle (Twin)',
            'league4' => 'League Battle (Quad)',
        ],
    ],
    'private' => [
        'name' => 'Private Battle',
        'details' => ['private'],
    ],
];

?>
<div class="container">
  <?= Html::tag(
    'h1',
    Yii::t('app-show-v2', "{name}'s Monthly Report - {date}", [
      'name' => Html::a(
        Html::encode($user->name),
        ['show-v2/user', 'screen_name' => $user->screen_name],
      ),
      'date' => Html::encode(
        Yii::$app->formatter->asDate(
          sprintf('%d-%02d', $year, $month),
          Yii::t('app', 'MMMM y'),
        ),
      ),
    ]),
  ) . "\n" ?>

  <?= SnsWidget::widget() . "\n" ?>

<?php if (!TypeHelper::isBlank($next) || !TypeHelper::isBlank($prev)) { ?>
  <div class="row mb-3">
    <div class="col-xs-6">
<?php if (!TypeHelper::isBlank($prev)) { ?>
      <?= Html::a(
        implode(' ', [
          Icon::prevPage(),
          Html::encode(Yii::t('app', 'Prev. Month')),
        ]),
        $prev,
        ['class' => 'btn btn-default'],
      ) . "\n" ?>
<?php } ?>
    </div>
    <div class="col-xs-6 pull-right text-right">
<?php if (!TypeHelper::isBlank($next)) { ?>
      <?= Html::a(
        implode(' ', [
          Html::encode(Yii::t('app', 'Next Month')),
          Icon::nextPage(),
        ]),
        $next,
        ['class' => 'btn btn-default'],
      ) . "\n" ?>
<?php } ?>
    </div>
  </div>
<?php } ?>

  <h2><?= Html::encode(Yii::t('app-results', 'Win %')) ?></h2>
  <div class="row">
<?php foreach ($modes as $modeKey => $modeInfo) { ?>
<?php $item = $abstract[$modeKey] ?? null ?>
    <div class="col-12 col-md-6 col-lg-3 mb-3">
      <h3 class="mt-0">
<?php if ($item !== null && $modeKey !== 'private' && $modeKey !== 'nawabari') { ?>
        <?= Html::tag(
          'a',
          Icon::scrollTo(),
          ['href' => '#' . $modeKey],
        ) . "\n" ?>
<?php } ?>
        <?= Html::encode(Yii::t('app-rule2', $modeInfo['name'])) . "\n" ?>
      </h3>
<?php if ($item !== null) { ?>
      <?= $this->render('//show-v2/user-stat-monthly-report/win-pct', [
        'battles' => $item->battles,
        'wins' => $item->wins,
      ]) . "\n" ?>
<?php } else { ?>
      <p class="text-muted m-0">
        <?= Html::encode(Yii::t('app', 'No Data')) . "\n" ?>
      </p>
<?php } ?>
    </div>
<?php } ?>
  </div>

<?php
foreach ($modes as $modeKey => $modeInfo) {
  if ($modeKey !== 'private' && $modeKey !== 'nawabari' && isset($abstract[$modeKey])) {
    if (($modeInfo['details'] ?? []) !== []) {
      echo Html::beginTag('div', ['id' => $modeKey]) . "\n";
      foreach ($modeInfo['details'] as $detailKey => $detailName) {
        if (isset($rulesAndStages[$detailKey])) {
          echo '<hr>';
          echo $this->render('//show-v2/user-stat-monthly-report/mode', [
            'modeKey' => $detailKey,
            'modeName' => $detailName,
            'data' => $rulesAndStages[$detailKey],
          ]) . "\n";
        }
      }
      echo Html::endTag('div') . "\n";
    } else {
      echo '<hr>';
      echo $this->render('//show-v2/user-stat-monthly-report/mode', [
        'modeKey' => $modeKey,
        'modeName' => $modeInfo['name'],
        'data' => $rulesAndStages[$modeKey],
      ]) . "\n";
    }
  }
}
?>
</div>
