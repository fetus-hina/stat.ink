<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use SensitiveParameter;
use app\components\db\Connection;

use function implode;
use function sprintf;
use function var_export;

/**
 * Renders a config file of the database connection, such as config/db.php
 */
final class DbConfigFile
{
    public static function render(
        string $host,
        string $dbname,
        string $username,
        #[SensitiveParameter]
        string $password,
    ): string {
        $options = [
            'class' => Connection::class,
            'dsn' => sprintf('pgsql:host=%s;port=5432;dbname=%s', $host, $dbname),
            'username' => $username,
            'password' => $password,
            'charset' => 'UTF-8',
            'enableSchemaCache' => true,
            'schemaCache' => 'schemaCache',
        ];

        $lines = [];
        foreach ($options as $key => $value) {
            $lines[] = sprintf('    %s => %s,', var_export($key, true), var_export($value, true));
        }

        return "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n" . implode("\n", $lines) . "\n];\n";
    }
}
