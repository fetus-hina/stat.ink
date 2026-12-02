<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Mode2;
use app\models\Rule2;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var View $this
 * @var array{key: string, rules: array<string, array{key: string, name: string, maps: array<string, array{key: string, name: string, battles: int, wins: int}>}>} $data
 */

$rules = TypeHelper::instanceOf(Mode2::findOne(['key' => 'gachi']), Mode2::class)->rules;
usort($rules, static fn (Rule2 $a, Rule2 $b): int => $a->id <=> $b->id);

?>
<div class="row">
<?php foreach ($rules as $rule) { ?>
  <div class="col-12 col-md-6 col-lg-3 mb-3">
    <?= $this->render('//show-v2/user-stat-monthly-report/summarized-rule', [
      'rule' => $rule->attributes,
      'maps' => $data['rules'][$rule->key]['maps'] ?? null,
    ]) . "\n" ?>
  </div>
<?php } ?>
</div>
