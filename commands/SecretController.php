<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use app\components\db\Connection;
use app\components\helpers\GeoipCipher;
use yii\console\Controller;
use yii\helpers\Console;

use function addslashes;
use function base64_encode;
use function ceil;
use function file_exists;
use function file_put_contents;
use function http_build_query;
use function is_bool;
use function max;
use function random_bytes;
use function sprintf;
use function strtr;
use function substr;
use function umask;

final class SecretController extends Controller
{
    public function actionCookie(): void
    {
        $this->stdout('Creating secret key file "config/cookie-secret.php"... ', Console::FG_YELLOW);
        $length = 32;
        $binLength = max(1, (int)ceil($length * 3 / 4));
        $binary = random_bytes($binLength);
        $key = substr(strtr(base64_encode($binary), '+/=', '_-.'), 0, $length);
        file_put_contents(
            __DIR__ . '/../config/cookie-secret.php',
            sprintf("<?php\n\ndeclare(strict_types=1);\n\nreturn '%s';\n", $key),
        );
        $this->stdout("Done.\n", Console::FG_GREEN);
    }

    public function actionAuthkey(): void
    {
        $this->stdout('Creating secret key file "config/authkey-secret.php"... ', Console::FG_YELLOW);
        $length = 64;
        $binLength = max(1, (int)ceil($length * 3 / 4));
        $binary = random_bytes($binLength);
        $key = substr(strtr(base64_encode($binary), '+/=', '_-.'), 0, $length);
        file_put_contents(
            __DIR__ . '/../config/authkey-secret.php',
            sprintf("<?php\n\ndeclare(strict_types=1);\n\nreturn '%s';\n", $key),
        );
        $this->stdout("Done.\n", Console::FG_GREEN);
    }

    /**
     * Creates the secret to encrypt the GeoIP database.
     * The same secret must be placed in the development and production environments.
     */
    public function actionGeoip(): int
    {
        $path = __DIR__ . '/../config/geoip-secret.php';
        if (file_exists($path)) {
            $this->stderr("config/geoip-secret.php already exists. Remove it first to recreate.\n", Console::FG_RED);
            return 1;
        }

        $this->stdout('Creating secret key file "config/geoip-secret.php"... ', Console::FG_YELLOW);
        $key = GeoipCipher::generateSecret();

        // Create the file as 0600 from the start, so that the secret is never readable by others
        $oldUmask = umask(0077);
        try {
            $written = file_put_contents(
                $path,
                sprintf("<?php\n\ndeclare(strict_types=1);\n\nreturn '%s';\n", $key),
            );
        } finally {
            umask($oldUmask);
        }

        if ($written === false) {
            $this->stdout("Failed.\n", Console::FG_RED);
            return 1;
        }

        $this->stdout("Done.\n", Console::FG_GREEN);
        return 0;
    }

    public function actionDb(string $host = 'localhost', ?string $password = null): void
    {
        $this->stdout('Creating "config/db.php"... ', Console::FG_YELLOW);
        if (($password ?? '') === '') {
            $passwordBits = 128;
            $length = max(1, (int)ceil($passwordBits / 8));
            $binary = random_bytes($length); // PHP 7 native random_bytes() or compat-lib's one
            $password = substr(strtr(base64_encode($binary), '+/=', '_-.'), 0, $length);
        }

        $dsnOptions = [
            'host' => $host,
            'port' => '5432',
            'dbname' => 'statink',
        ];

        /** @var array<string, bool|string|null> $options */
        $options = [
            'class' => Connection::class,
            'dsn' => $this->makeDsn('pgsql', $dsnOptions),
            'username' => 'statink',
            'password' => $password,
            'charset' => 'UTF-8',
            'enableSchemaCache' => true,
            'schemaCache' => 'schemaCache',
        ];

        $file = "<?php\n\ndeclare(strict_types=1);\n\n";
        $file .= "return [\n";
        foreach ($options as $k => $v) {
            if (is_bool($v)) {
                $file .= "    '{$k}' => " . ($v ? 'true' : 'false') . ",\n";
            } else {
                $file .= "    '{$k}' => '" . addslashes($v ?? '') . "',\n";
            }
        }
        $file .= "];\n";
        file_put_contents(
            __DIR__ . '/../config/db.php',
            $file,
        );
        $this->stdout("Done.\n", Console::FG_GREEN);
    }

    /**
     * @param array<string, string> $options
     */
    private function makeDsn(string $driver, array $options): string
    {
        return $driver . ':' . http_build_query($options, '', ';');
    }
}
