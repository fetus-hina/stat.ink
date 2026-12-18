<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use app\components\helpers\DbConfigFile;
use app\components\helpers\GeoipCipher;
use yii\console\Controller;
use yii\helpers\Console;

use function base64_encode;
use function ceil;
use function file_exists;
use function file_put_contents;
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
        $this->writeDbConfig('config/db.php', $host, 'statink', $password);
    }

    /**
     * Creates config/test-db.php, the connection to the database for the tests.
     * The tests use only this database and never fall back to config/db.php.
     */
    public function actionTestDb(
        string $host = 'localhost',
        ?string $password = null,
        string $dbname = 'statink_test',
    ): void {
        $this->writeDbConfig('config/test-db.php', $host, $dbname, $password);
    }

    private function writeDbConfig(string $file, string $host, string $dbname, ?string $password): void
    {
        $this->stdout("Creating \"{$file}\"... ", Console::FG_YELLOW);
        if (($password ?? '') === '') {
            $passwordBits = 128;
            $length = max(1, (int)ceil($passwordBits / 8));
            $binary = random_bytes($length);
            $password = substr(strtr(base64_encode($binary), '+/=', '_-.'), 0, $length);
        }

        file_put_contents(
            __DIR__ . '/../' . $file,
            DbConfigFile::render($host, $dbname, 'statink', $password),
        );
        $this->stdout("Done.\n", Console::FG_GREEN);
    }
}
