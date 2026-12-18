<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

$config = require __DIR__ . '/../../config/console.php';
$config['components']['db'] = require __DIR__ . '/db.php';

return $config;
