<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\actions\show\v3\stats\WinKdStats;
use app\models\Rule3;
use app\models\User;
use app\models\Weapon3;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 * @var array<string, Weapon3> $weapons
 * @var array<string, Rule3> $rules
 * @var array<string, array<string, WinKdStats>> $stats
 */

// Empty statement on purpose: without it, PHPStan attaches the @var block above
// to the foreach and the closures in the loop cannot see $this and the others.
; // phpcs:ignore SlevomatCodingStandard.PHP.UselessSemicolon.UselessSemicolon

foreach ($weapons as $weaponKey => $weapon) {
  $weaponStats = $stats[$weaponKey] ?? null;
  if (($weaponStats ?? []) === []) {
    continue;
  }

  echo Html::tag(
    'tr',
    implode(
      '',
      [
        $this->render(
          'cell-weapon',
          array_merge(['stats' => $weaponStats], compact('weapon', 'user')),
        ),
        implode(
          '',
          array_map(
            fn (string $ruleKey, Rule3 $rule): string => $this->render('cell-data', [
              'rule' => $rule,
              'stats' => $weaponStats[$ruleKey] ?? null,
              'user' => $user,
              'weapon' => $weapon,
            ]),
            array_keys($rules),
            array_values($rules),
          ),
        ),
      ],
    ),
  ) . "\n";
}
