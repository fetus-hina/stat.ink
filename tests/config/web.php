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

// @webroot is the directory of the entry script, which the tests give as a relative path, so the images
// of the battles would be written into the current directory: write them under tests/_output instead
$config['components']['request']['scriptFile'] = dirname(__DIR__) . '/_output/web/index.php';

// The assets, which the HTML error pages publish, stay in the real web/assets, since the tests remove
// tests/_output/web (see tests/api/v3/BattleImageCest.php)
$config['components']['assetManager']['basePath'] = '@app/web/assets';

// The error pages of the site need the built resources, which the API Test job of the CI does not build;
// the tests check the status codes, so Yii renders its plain error page instead
$config['components']['errorHandler']['errorAction'] = null;

// Lepton is configured per host (config/lepton.php); the tests write plain JPEG files
$config['params']['lepton']['mode'] = 'none';

return $config;
