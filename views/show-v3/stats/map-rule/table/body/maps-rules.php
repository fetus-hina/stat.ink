<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\show\v3\stats\WinKdStats;
use app\models\Map3;
use app\models\Rule3;
use app\models\User;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 * @var array<string, Map3> $maps
 * @var array<string, Rule3> $rules
 * @var array<string, array<string, WinKdStats>> $mapStats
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
      'stats' => $mapStats[$mapKey][$ruleKey] ?? null,
      'user' => $user,
    ]);
  }
  echo '</tr>';
}
