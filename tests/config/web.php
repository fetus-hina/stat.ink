<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\caching\ArrayCache;
use yii\web\CacheSession;

// web/index.php requires it before config/web.php
require_once __DIR__ . '/../../config/web-bootstrap.php';

$config = require __DIR__ . '/../../config/web.php';
$config['components']['db'] = require __DIR__ . '/db.php';

// The database session writes when the application ends, after the test rolled back its
// transaction, so keep the sessions in the memory of the application of each test
$config['components']['session'] = [
    'class' => CacheSession::class,
    'cache' => ['class' => ArrayCache::class],
];

return $config;
