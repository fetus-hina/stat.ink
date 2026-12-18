<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

// The tests connect only to the database of config/test-db.php, and never fall back to
// config/db.php, which is the database of the development or production environment.
$path = __DIR__ . '/../../config/test-db.php';
if (!file_exists($path)) {
    throw new RuntimeException(
        'config/test-db.php does not exist. Create it with ./yii secret/test-db <host> <password> [<dbname>]',
    );
}

return require $path;
