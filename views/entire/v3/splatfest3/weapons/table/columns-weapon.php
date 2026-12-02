<?php

/**
 * @copyright Copyright (C) 2024-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;

return array_merge(
  [
    require __DIR__ . '/columns/weapon.php',
    require __DIR__ . '/columns/icon-subweapon.php',
    require __DIR__ . '/columns/icon-special.php',
  ],
  TypeHelper::array(require __DIR__ . '/columns-common.php'),
);
