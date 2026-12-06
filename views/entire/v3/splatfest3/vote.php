<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\widgets\Icon;
use yii\bootstrap\Progress;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var View $this
 * @var array<string, int> $votes
 * @var array<string, string> $colors
 * @var array<string, string> $names
 */

$this->registerCss(
    implode(
        '',
        array_map(
            static fn (string $key): string => vsprintf('.progress-bar-%s{background-color:#%s}', [
                $key,
                $colors[$key],
            ]),
            ['team1', 'team2', 'team3'],
        ),
    ),
);

?>
<div class="panel panel-default mb-3">
  <div class="panel-heading">
    <?= Html::encode(Yii::t('app-entire', 'Estimated Vote %')) . "\n" ?>
  </div>
  <div class="panel-body pb-0">
    <p class="mb-1 small text-muted">
      <?= Html::encode(
        vsprintf('%s: %s', [
          Yii::t('app-statistics', 'Samples'),
          Yii::$app->formatter->asInteger(array_sum($votes)),
        ]),
      ) . "\n" ?>
    </p>
    <p class="mb-1 small text-muted">
      <?= Yii::t('app-entire', 'Idea: {source}', [
        'source' => Html::a(
          vsprintf('%s %s', [
            Icon::twitter(),
            '@splatoon_weapon',
          ]),
          'https://twitter.com/splatoon_weapon/status/1612147667446157313',
        ),
      ]) . "\n" ?>
    </p>

    <div class="row">
      <div class="col-xs-12 mb-3" style="max-width:400px">
        <?= Progress::widget([
          'bars' => array_map(
            static fn (string $key, int $count): array => [
              'percent' => 100.0 * $count / array_sum($votes),
              'label' => Yii::$app->formatter->asPercent($count / array_sum($votes), 0),
              'options' => [
                'class' => "progress-bar-{$key} auto-tooltip",
                'title' => Yii::t('db/splatfest3/team', $names[$key]),
              ],
            ],
            array_keys($votes),
            array_values($votes),
          ),
        ]) . "\n" ?>
      </div>
      <div class="col-xs-12 mb-3">
        <table class="table table-striped table-bordered my-0" style="width:auto">
          <thead>
            <tr>
              <th></th>
              <th><?= Html::encode(Yii::t('app', 'Team')) ?></th>
              <th><?= Html::encode(Yii::t('app-entire', 'Vote %')) ?></th>
              <th><?= Html::encode(Yii::t('app-statistics', 'Samples')) ?></th>
            </tr>
          </thead>
          <tbody>
<?php foreach ($votes as $key => $count) { ?>
            <tr>
              <?= Html::tag('td', '', [
                'style' => [
                  'width' => '1ex',
                  'background-color' => "#{$colors[$key]}",
                ],
              ]) . "\n" ?>
              <td><?= Html::encode(Yii::t('db/splatfest3/team', $names[$key])) ?></td>
              <?= Html::tag(
                'td',
                Html::encode(Yii::$app->formatter->asPercent($count / array_sum($votes), 1)),
                ['class' => 'text-right'],
              ) . "\n" ?>
              <?= Html::tag(
                'td',
                Html::encode(Yii::$app->formatter->asInteger($count)),
                ['class' => 'text-right'],
              ) . "\n" ?>
            </tr>
<?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
