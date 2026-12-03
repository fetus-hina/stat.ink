<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\Map3;
use app\models\Rule3;
use app\models\User;
use yii\helpers\ArrayHelper;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 * @var array<string, Map3> $maps
 * @var array<string, Rule3> $rules
 * @var array<string, array<string, array<string, mixed>>> $mapStats
 */

// Empty statement on purpose: without it, PHPStan attaches the @var block above
// to the foreach and the closures in the loop cannot see $this and the others.
; // phpcs:ignore SlevomatCodingStandard.PHP.UselessSemicolon.UselessSemicolon

foreach ($maps as $mapKey => $map) {
  echo '<tr>';
  echo $this->render('cell-map', compact('map', 'user'));
  foreach ($rules as $ruleKey => $rule) {
    echo $this->render('cell-data', [
      'map' => $map,
      'rule' => $rule,
      'stats' => ArrayHelper::getValue($mapStats, [$mapKey, $ruleKey]),
      'user' => $user,
    ]);
  }
  echo '</tr>';
}
