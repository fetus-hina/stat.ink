<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\Battle;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var Battle $battle
 * @var View $this
 */

$headgear = $battle->headgear;
$clothing = $battle->clothing;
$shoes = $battle->shoes;

$gears = [$headgear, $clothing, $shoes];
?>
<table class="table table-bordered table-condensed" style="margin-bottom:0">
  <thead>
    <tr>
      <th></th>
      <th><?= Html::encode(Yii::t('app-gear', 'Headgear')) ?></th>
      <th><?= Html::encode(Yii::t('app-gear', 'Clothing')) ?></th>
      <th><?= Html::encode(Yii::t('app-gear', 'Shoes')) ?></th>
    </tr>
  </thead>
  <tbody>
<?php if ($headgear?->gear_id !== null || $clothing?->gear_id !== null || $shoes?->gear_id !== null) : ?>
    <tr>
      <th><?= Html::encode(Yii::t('app-battle', 'Gear')) ?></th>
<?php foreach ($gears as $gear) : ?>
      <td><?= Html::encode($gear?->gear_id !== null ? Yii::t('app-gear', $gear->gear->name ?? '') : '?') ?></td>
<?php endforeach ?>
    </tr>
<?php endif ?>
    <tr>
      <th><?= Html::encode(Yii::t('app', 'Primary Ability')) ?></th>
<?php foreach ($gears as $gear) : ?>
      <td><?= Html::encode($gear?->primaryAbility !== null ? Yii::t('app-ability', $gear->primaryAbility->name) : '') ?></td>
<?php endforeach ?>
    </tr>
<?php foreach (range(0, 2) as $i) : ?>
    <tr>
<?php if ($i === 0) : ?>
      <th rowspan="3"><?= Html::encode(Yii::t('app-battle', 'Secondary Abilities')) ?></th>
<?php endif ?>
<?php foreach ($gears as $gear) : ?>
      <td><?= Html::encode(
        count($gear->secondaries ?? []) > $i
          ? ($gear->secondaries[$i]->ability ?? null) !== null
            ? Yii::t('app-ability', $gear->secondaries[$i]->ability->name ?? '')
            : Yii::t('app-ability', '(Locked)')
          : '',
      ) ?></td>
<?php endforeach ?>
    </tr>
<?php endforeach ?>
  </tbody>
</table>
<p class="text-right">
  <a href="#effect"><?= Html::encode(Yii::t('app-show', 'Ability Effect')) ?></a>
</p>
