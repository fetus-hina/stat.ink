<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\salmon\v3\stats\schedule\WeaponStats;
use app\components\widgets\Icon;
use app\models\SalmonSchedule3;
use app\models\SalmonScheduleWeapon3;
use app\models\SalmonWeapon3;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\web\View;

/**
 *
 * @var SalmonSchedule3 $schedule
 * @var View $this
 * @var array<int, SalmonWeapon3> $weapons
 * @var array<int, WeaponStats> $weaponStats
 */

if ($weaponStats === []) {
  return;
}

$normalWaves = array_sum(array_map(static fn (WeaponStats $v): int => $v->normalWaves, $weaponStats));
$xtraWaves = array_sum(array_map(static fn (WeaponStats $v): int => $v->xtraWaves, $weaponStats));
if ($normalWaves < 1 || $xtraWaves < 0) {
  return;
}

$isRandomSchedule = array_sum(
  array_map(
    static fn (SalmonScheduleWeapon3 $w): int => $w->random_id === null ? 0 : 1,
    $schedule->salmonScheduleWeapon3s,
  ),
) > 0;

$fmt = Yii::$app->formatter;

?>
<h3><?= Html::encode(Yii::t('app-salmon3', 'Supplied Weapons')) ?></h3>
<div class="table-responsive">
  <?= Html::beginTag('table', [
    'class' => [
      'table',
      'table-bordered',
      'table-condensed',
      'table-striped',
      'mb-0',
    ],
  ]) . "\n" ?>
    <thead>
      <tr>
        <th class="text-center" rowspan="2"><?= Html::encode(Yii::t('app', 'Weapon')) ?></th>
        <th class="text-center" colspan="2"><?= Html::encode(Yii::t('app', 'Total')) ?></th>
        <th class="text-center" colspan="3"><?= Html::encode(Yii::t('app-salmon3', 'Normal Waves')) ?></th>
        <th class="text-center" colspan="3"><?= Html::encode(Yii::t('app-salmon3', 'XTRAWAVE')) ?></th>
      </tr>
      <tr>
        <th class="text-center"><?= Html::encode(Yii::t('app-salmon2', 'Waves')) ?></th>
        <th class="text-center"><?= Html::encode(Yii::t('app-salmon3', 'Loan %')) ?></th>
        <th class="text-center"><?= Html::encode(Yii::t('app-salmon2', 'Waves')) ?></th>
        <th class="text-center"><?= Html::encode(Yii::t('app-salmon3', 'Loan %')) ?></th>
        <th class="text-center"><?= Html::encode(Yii::t('app-salmon2', 'Clear %')) ?></th>
        <th class="text-center"><?= Html::encode(Yii::t('app-salmon2', 'Waves')) ?></th>
        <th class="text-center"><?= Html::encode(Yii::t('app-salmon3', 'Loan %')) ?></th>
        <th class="text-center"><?= Html::encode(Yii::t('app-salmon3', 'Defeat %')) ?></th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <?= Html::tag(
          'th',
          Html::encode(sprintf('(%s)', Yii::t('app', 'Total'))),
          [
            'class' => 'text-center',
            'scope' => 'row',
          ],
        ) . "\n" ?>
        <?= Html::tag(
          'td',
          Html::encode($fmt->asInteger($normalWaves + $xtraWaves)),
          ['class' => 'text-center'],
        ) . "\n" ?>
        <td class="text-center">-</td>
        <?= Html::tag(
          'td',
          Html::encode($fmt->asInteger($normalWaves)),
          ['class' => 'text-center'],
        ) . "\n" ?>
        <td class="text-center">-</td>
        <?= Html::tag(
          'td',
          Html::encode(
            $fmt->asPercent(
              array_sum(array_map(static fn (WeaponStats $v): int => $v->normalCleared, $weaponStats)) / $normalWaves,
              1,
            ),
          ),
          ['class' => 'text-center'],
        ) ?>
<?php if ($xtraWaves > 0) { ?>
        <?= Html::tag(
          'td',
          Html::encode($fmt->asInteger($xtraWaves)),
          ['class' => 'text-center'],
        ) . "\n" ?>
        <td class="text-center">-</td>
        <?= Html::tag(
          'td',
          Html::encode(
            $fmt->asPercent(
              array_sum(array_map(static fn (WeaponStats $v): int => $v->xtraCleared, $weaponStats)) / $xtraWaves,
              1,
            ),
          ),
          ['class' => 'text-center'],
        ) ?>
<?php } else { ?>
        <td></td>
        <td></td>
        <td></td>
<?php } ?>
      </tr>
<?php foreach ($weaponStats as $weaponId => $row) { ?>
      <tr>
        <?= Html::tag(
          'th',
          implode(' ', [
            Icon::s3Weapon($weapons[$weaponId] ?? null),
            Html::encode(Yii::t('app-weapon3', $weapons[$weaponId]->name ?? '?')),
          ]),
          ['scope' => 'row'],
        ) . "\n" ?>
        <?= Html::tag(
          'td',
          Html::encode($fmt->asInteger($row->totalWaves())),
          ['class' => 'text-center'],
        ) . "\n" ?>
        <?= Html::tag(
          'td',
          Html::encode(
            $fmt->asPercent(
              $row->totalWaves() / ($normalWaves + $xtraWaves),
              2,
            ),
          ),
          ['class' => 'text-center'],
        ) . "\n" ?>
<?php if ($row->normalWaves > 0) { ?>
        <?= Html::tag(
          'td',
          Html::encode($fmt->asInteger($row->normalWaves)),
          ['class' => 'text-center'],
        ) . "\n" ?>
        <?= Html::tag(
          'td',
          Html::encode($fmt->asPercent($row->normalWaves / $normalWaves, 2)),
          ['class' => 'text-center'],
        ) . "\n" ?>
        <?= Html::tag(
          'td',
          Html::encode($fmt->asPercent($row->normalClearRate(), 1)),
          ['class' => 'text-center'],
        ) . "\n" ?>
<?php } else { ?>
        <td></td>
        <td></td>
        <td></td>
<?php } ?>
<?php if ($row->xtraWaves > 0) { ?>
        <?= Html::tag(
          'td',
          Html::encode($fmt->asInteger($row->xtraWaves)),
          ['class' => 'text-center'],
        ) . "\n" ?>
        <?= Html::tag(
          'td',
          Html::encode($fmt->asPercent($row->xtraWaves / $xtraWaves, 2)),
          ['class' => 'text-center'],
        ) . "\n" ?>
        <?= Html::tag(
          'td',
          Html::encode($fmt->asPercent($row->xtraClearRate(), 1)),
          ['class' => 'text-center'],
        ) . "\n" ?>
<?php } else { ?>
        <td></td>
        <td></td>
        <td></td>
<?php } ?>
      </tr>
<?php } ?>
    </tbody>
  </table>
</div>
<?= Html::tag(
  'p',
  implode(' ', ArrayHelper::withoutBlanks([
    Yii::t(
      'app-salmon3',
      'Note that this data is too small data size to speak of weapon loan rates.',
    ),
    $isRandomSchedule
      ? Yii::t('app-salmon3', 'For a more accurate weapon loan rate, see {link}.', [
        'link' => Html::a(
          Yii::t('app-salmon3', 'Random Loan Rate'),
          ['entire/salmon3-random-loan',
            'id' => $schedule->id,
          ],
        ),
      ])
      : null,
  ])),
  [
    'class' => [
      'mb-3',
      'mt-1',
      'small',
      'text-muted',
    ],
  ],
) . "\n" ?>
