<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\Battle3;
use yii\web\View;

/**
 * @var View $this
 */

return static fn (Battle3 $model): array => [
  'class' => array_filter(
    [
      'battle-row',
      $model->has_disconnect ? 'disconnected' : null,
    ],
    static fn (?string $v): bool => $v !== null,
  ),
];
