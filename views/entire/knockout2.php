<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\entire\knockout\KnockoutCount;
use app\actions\entire\knockout2\StageRuleKnockouts;
use app\assets\EntireKnockoutAsset;
use app\components\helpers\DateTimeHelper;
use app\components\widgets\SnsWidget;
use app\models\Knockout2FilterForm;
use app\models\Map2;
use app\models\RankGroup2;
use app\models\Rule2;
use statink\yii2\stages\spl2\Spl2Stage;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\View;
use yii\widgets\ActiveForm;

/**
 * @var Knockout2FilterForm $form
 * @var View $this
 * @var array<string, array<string, StageRuleKnockouts>> $data By the key of the stage and of the mode
 */

$title = Yii::t('app-entire', 'Knockout Rate');
$this->title = Yii::$app->name . ' | ' . $title;

$this->registerMetaTag(['name' => 'twitter:card', 'content' => 'summary']);
$this->registerMetaTag(['name' => 'twitter:title', 'content' => $title]);
$this->registerMetaTag(['name' => 'twitter:description', 'content' => $title]);
$this->registerMetaTag(['name' => 'twitter:site', 'content' => '@stat_ink']);

EntireKnockoutAsset::register($this);

$rules = [];
foreach (Rule2::find()->where(['<>', 'key', 'nawabari'])->orderBy(['id' => SORT_ASC])->all() as $_rule) {
  $rules[$_rule->key] = Yii::t('app-rule2', $_rule->name);
}

$maps = [];
$_query = Map2::find()
  ->where(['and',
    ['<>', 'key', 'mystery'],
    ['not', ['like', 'key', 'mystery_%', false]],
  ]);
foreach ($_query->all() as $_map) {
  $maps[$_map->key] = Yii::t('app-map2', $_map->name);
}
asort($maps);

// ルール別の合計データを作成する
$_total = [];
foreach (array_keys($rules) as $_key) {
  $_counts = [];
  foreach ($data as $_map) {
    if (($_stats = $_map[$_key] ?? null) !== null) {
      $_counts[] = $_stats->count;
    }
  }
  $_total[$_key] = KnockoutCount::sum($_counts);
}

$this->registerCss(Html::renderCss([
  'table' => [
    'min-width' => sprintf('%dpx', 220 * (count($rules) + 1)),
  ],
  'th,td' => [
    'width' => sprintf('%.f%%', 100 / (count($rules) + 1)),
  ],
]));
?>
<div class="container">
  <h1>
    <?= Html::encode($title) . "\n" ?>
  </h1>
  <?= SnsWidget::widget() . "\n" ?>

  <aside>
    <nav>
      <?= $this->render('knockout/version-tabs', ['version' => 2]) . "\n" ?>
    </nav>
  </aside>

  <p>
    <?= Html::encode(Yii::t('app', 'Excluded: Private Battles')) . "\n" ?>
  </p>

  <?php $_form = ActiveForm::begin([
      'action' => ['entire/knockout2'],
      'method' => 'get',
      'options' => [
        'id' => 'filter-form',
        'class' => 'form-inline',
        'style' => [
          'margin-top' => '20px',
        ],
      ],
      'enableClientValidation' => false,
    ]);
    echo "\n"
  ?>
    <?= $_form->field($form, 'lobby')
      ->label(false)
      ->dropDownList([
        '' => Yii::t('app-rule2', 'Any Lobby'),
        'standard' => Yii::t('app-rule2', 'Ranked Battle (Solo)'),
        'squad' => Yii::t('app-rule2', 'League Battle'),
        'squad_2' => '┣ ' . Yii::t('app-rule2', 'League Battle (Twin)'),
        'squad_4' => '┗ ' . Yii::t('app-rule2', 'League Battle (Quad)'),
      ], [
        'onchange' => 'document.getElementById("filter-form").submit()',
      ]) . "\n"
    ?>
    <?= $_form->field($form, 'rank')
      ->label(false)
      ->dropDownList(array_merge(
        ['' => Yii::t('app-rank2', 'Any Rank')],
        (static function (): array {
          $groups = [];
          foreach (RankGroup2::find()->orderBy(['rank' => SORT_DESC])->all() as $group) {
            $groups[$group->key] = Yii::t('app-rank2', $group->name);
          }
          return $groups;
        })(),
      ), [
        'onchange' => 'document.getElementById("filter-form").submit()',
      ]) . "\n"
    ?>
  <?php ActiveForm::end(); echo "\n"; ?>
  <div class="table-responsive table-responsive-force">
    <table class="table table-condensed graph-container">
      <thead>
        <tr>
<?php $_width = 100 / (count($rules) + 1) ?>
          <?= Html::tag('th', '', [
            'style' => [
              'width' => $_width . '%',
              'min-width' => '200px',
            ],
          ]) . "\n" ?>
<?php foreach ($rules as $_key => $_name) { ?>
          <?= Html::tag('th', Html::encode($_name), [
            'style' => [
              'width' => $_width . '%',
              'min-width' => '200px',
            ],
          ]) . "\n" ?>
<?php } ?>
        </tr>
      </thead>
      <tbody>
        <tr>
          <th><?= $this->render('knockout/legends') ?></th>
<?php foreach (array_keys($rules) as $_key) { ?>
          <td>
<?php if ($_total[$_key]->battles > 0) { ?>
            <?= Html::tag('div', '', [
              'class' => 'pie-flot-container',
              'data' => [
                'json' => Json::encode($_total[$_key]->pieData()),
              ],
            ]) . "\n" ?>
<?php } ?>
          </td>
<?php } ?>
        </tr>
<?php foreach ($maps as $_mapKey => $_mapName) { ?>
        <tr>
          <th>
            <?= Html::encode($_mapName) ?><br>
            <?= Spl2Stage::img('daytime', $_mapKey, ['class' => 'map-image']) . "\n" ?>
          </th>
<?php foreach (array_keys($rules) as $_ruleKey) { ?>
          <td>
<?php $_data = $data[$_mapKey][$_ruleKey] ?? null ?>
<?php if ($_data !== null && $_data->count->battles > 0) { ?>
            <?= Html::tag('div', '', [
              'class' => 'pie-flot-container',
              'data' => [
                'json' => Json::encode($_data->count->pieData()),
              ],
            ]) . "\n" ?>
<?php if (($_t = $_data->avgGameSeconds()) !== null) { ?>
            <?= Html::tag(
              'p',
              Html::encode(Yii::t(
                'app',
                'Avg. game in {time}',
                [
                  'time' => DateTimeHelper::formatMinutesSeconds($_t),
                ],
              )),
              [
                'class' => 'text-center small m-0',
              ],
            ) . "\n" ?>
<?php } ?>
<?php if (($_t = $_data->avgKnockoutSeconds()) !== null) { ?>
            <?= Html::tag(
              'p',
              Html::encode(Yii::t(
                'app-entire',
                'Avg. K.O. in {time}',
                [
                  'time' => DateTimeHelper::formatMinutesSeconds($_t),
                ],
              )),
              [
                'class' => 'text-center small m-0',
              ],
            ) . "\n" ?>
<?php } ?>
<?php } ?>
          </td>
<?php } ?>
        </tr>
<?php } ?>
      </tbody>
    </table>
  </div>
</div>
