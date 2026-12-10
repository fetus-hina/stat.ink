<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\show\v2\userStatReport\ReportRow;
use app\assets\Spl2WeaponAsset;
use app\assets\UserStatReportAsset;
use app\components\helpers\TypeHelper;
use app\components\widgets\Icon;
use app\components\widgets\SnsWidget;
use app\models\Battle2;
use app\models\User;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 * @var list<ReportRow> $list
 * @var string|null $next
 * @var string|null $prev
 */

$title = Yii::t('app-battle', "{name}'s Battle Report", ['name' => $user->name]);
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
UserStatReportAsset::register($this);
$weapons = Spl2WeaponAsset::register($this);
?>
<div class="container">
  <h1><?= Yii::t('app-battle', "{name}'s Battle Report", [
    'name' => Html::a(
      Html::encode($user->name),
      ['show-v2/user', 'screen_name' => $user->screen_name],
    ),
  ]) ?></h1>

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
  <div class="table-responsive">
    <table class="table table-striped table-condensed">
      <thead>
        <tr>
          <th></th>
<?php $_list = [
    Yii::t('app', 'Lobby'),
    Yii::t('app', 'Mode'),
    Yii::t('app', 'Team ID'),
    Yii::t('app', 'Stage'),
    Yii::t('app', 'Weapon'),
    Yii::t('app', 'Battles'),
    Yii::t('app-results', 'Win %'),
    Yii::t('app-results', 'k'),
    Yii::t('app-results', 'd'),
    Yii::t('app-results', 'k+a'),
    Yii::t('app-results', 'sp'),
    Yii::t('app-results', 'KR'),
]; ?>
<?php foreach ($_list as $_value) { ?>
          <?= Html::tag('th', Html::encode($_value)) . "\n" ?>
<?php } ?>
        </tr>
      </thead>
      <tbody>
<?php $_lastDate = null ?>
<?php foreach ($list as $row) { ?>
<?php $_date = $row->date->format('Y-m-d') ?>
<?php if ($_lastDate !== $_date) { ?>
<?php $_lastDate = $_date ?>
        <tr class="row-date">
          <?= Html::tag(
            'th',
            Html::encode(
              Yii::$app->formatter->asDate($row->date, 'full'),
            ),
            [
              'id' => 'date-' . $_date,
              'colspan' => 13,
            ],
          ) . "\n" ?>
        </tr>
<?php } ?>
        <tr>
          <td>
            <?= Html::a(
              Icon::search(),
              ['show-v2/user',
                'screen_name' => $user->screen_name,
                'filter' => [
                  'rule' => $row->ruleFilter(),
                  'map' => $row->mapKey,
                  'weapon' => $row->weaponKey,
                  'term' => 'term',
                  'term_from' => $_date . ' 00:00:00',
                  'term_to' => $_date . ' 23:59:59',
                  'timezone' => Yii::$app->timeZone,
                ],
              ],
            ) . "\n" ?>
          </td>
          <td><?= Html::encode($row->lobbyName()) ?></td>
          <td><?= Html::encode($row->ruleName) ?></td>
          <td><?=
            ($row->teamId ?? '') === ''
              ? ''
              : Html::a(
                implode('', [
                  Html::img(
                    TypeHelper::string(Battle2::teamIcon($row->teamId)),
                    [
                      'style' => [
                        'width' => 'auto',
                        'height' => '1.5em',
                      ],
                    ],
                  ),
                  Html::tag('code', Html::encode($row->teamId)),
                ]),
                ['show-v2/user',
                  'screen_name' => $user->screen_name,
                  'filter' => [
                    'filter' => "team:{$row->teamId}",
                  ],
                ],
              )
          ?></td>
          <td><?= Html::encode($row->mapName) ?></td>
          <td><?= implode(' ', [
            Html::img($weapons->getIconUrl($row->weaponKey), [
              'style' => [
                'height' => '1.5em',
              ],
            ]),
            Html::encode($row->weaponName),
          ]) ?></td>
          <td class="text-right"><?= Html::encode(Yii::$app->formatter->asInteger($row->battles)) ?></td>
          <td class="text-right"><?= Html::encode(
            ($_winRate = $row->winRate()) === null
              ? ''
              : Yii::$app->formatter->asPercent($_winRate, 1),
          ) ?></td>
<?php
$_fmt = static fn (int|float|string|null $value): string => $value === null
  ? ''
  : Yii::$app->formatter->asDecimal($value, 1);
?>
<?php foreach ([$row->kill, $row->death, $row->killOrAssist, $row->special] as $_summary) { ?>
          <td class="text-right">
            <?= $_summary->avg === null ? '' : Html::tag(
              'span',
              Html::encode(Yii::$app->formatter->asDecimal($_summary->avg, 1)),
              [
                'class' => 'auto-tooltip',
                'title' => Yii::t(
                  'app-statistics',
                  'max={max} min={min} average={avg} median={median} mode={mode}',
                  [
                    'max' => $_fmt($_summary->max),
                    'min' => $_fmt($_summary->min),
                    'avg' => $_fmt($_summary->avg),
                    'median' => $_fmt($_summary->median),
                    'mode' => $_fmt($_summary->mode),
                  ],
                ),
              ],
            ) . "\n" ?>
          </td>
<?php } ?>
          <td class="text-right"><?= Html::encode(
            ($_killRatio = $row->killRatio()) === null
              ? ''
              : Yii::$app->formatter->asDecimal($_killRatio, 2),
          ) ?></td>
        </tr>
<?php } ?>
<?php if ($list === []) { ?>
        <tr>
          <td colspan="13">
            <?= Html::encode(Yii::t('app', 'There are no data.')) . "\n" ?>
          </td>
        </tr>
<?php } ?>
      </tbody>
    </table>
  </div>
</div>
