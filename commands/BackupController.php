<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use DirectoryIterator;
use Override;
use Yii;
use app\components\helpers\TypeHelper;
use yii\console\Controller;
use yii\helpers\Console;

use function array_reverse;
use function array_slice;
use function count;
use function date;
use function dirname;
use function escapeshellarg;
use function fclose;
use function file_exists;
use function getcwd;
use function mkdir;
use function parse_str;
use function preg_match;
use function proc_close;
use function proc_open;
use function rsort;
use function sprintf;
use function str_replace;
use function stream_get_contents;
use function time;
use function unlink;

final class BackupController extends Controller
{
    public const int KEEP_ENTRIES = 7;

    #[Override]
    public $defaultAction = 'save';

    public function actionSave(bool $cleanup = true): int
    {
        $outPath = sprintf(
            '%s/statink-%s.dump.xz.gpg',
            Yii::getAlias('@app/runtime/backup'),
            date('YmdHis', time()),
        );
        if (!file_exists(dirname($outPath))) {
            mkdir(dirname($outPath), 0755, true);
        }

        $this->stdout('Dumping database... ', Console::FG_YELLOW);
        $execinfo = $this->createDumpCommandLine($outPath);
        $this->stdout("\n" . $execinfo['cmdline'] . "\n");
        $descriptorspec = [
            ['pipe', 'r'],
            ['pipe', 'w'],
        ];
        $pipes = [];
        // phpcs:ignore Generic.PHP.NoSilencedErrors -- proc_open() warns when it cannot start the process; the result tells it
        $proc = @proc_open(
            $execinfo['cmdline'],
            $descriptorspec,
            $pipes,
            TypeHelper::string(getcwd()),
            $execinfo['env'],
        );
        if ($proc === false) {
            $this->stdout("ERROR\n", Console::FG_RED);
            return 1;
        }
        fclose($pipes[0]);
        stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $status = proc_close($proc);
        if ($status !== 0) {
            $this->stdout("ERROR\n", Console::FG_RED);
            return 1;
        }
        $this->stdout("SUCCESS\n", Console::FG_GREEN);

        if ($cleanup) {
            return $this->actionCleanup();
        }

        return 0;
    }

    public function actionCleanup(): int
    {
        $dirPath = Yii::getAlias('@app/runtime/backup');
        if (!file_exists($dirPath)) {
            return 0;
        }

        $files = [];
        $it = new DirectoryIterator($dirPath);
        foreach ($it as $entry) {
            if (
                $entry->isFile() &&
                preg_match(
                    '/^statink-\d+\.dump\.xz\.(?:aes|gpg)$/',
                    $entry->getBasename(),
                    $match,
                ) === 1
            ) {
                $files[] = $entry->getPathname();
            }
        }

        rsort($files);
        if (count($files) > static::KEEP_ENTRIES) {
            $targets = array_reverse(array_slice($files, static::KEEP_ENTRIES));
            foreach ($targets as $path) {
                $this->stderr("DELETE {$path}\n");
                if (file_exists($path)) {
                    unlink($path);
                }
            }
        }

        return 0;
    }

    /**
     * @return array{cmdline: string, env: array<string, string>}
     */
    private function createDumpCommandLine(string $outPath): array
    {
        $config = TypeHelper::array(include __DIR__ . '/../config/db.php');
        $gpg = TypeHelper::array(include __DIR__ . '/../config/backup-gpg.php');
        $dsn = $this->parseDsn(TypeHelper::string($config['dsn']));
        $host = TypeHelper::stringOrNull($dsn['host'] ?? null) ?? '';
        $port = TypeHelper::stringOrNull($dsn['port'] ?? null) ?? '';
        $cmdline = sprintf(
            '/usr/bin/env %s -F c -Z 0 %s %s -U %s %s | %s -6 | %s -e -r %s --compress-algo %s --cipher-algo %s -o %s',
            escapeshellarg('pg_dump'),
            $host !== '' ? '-h ' . escapeshellarg($host) : '',
            $port !== '' ? '-p ' . escapeshellarg($port) : '',
            escapeshellarg(TypeHelper::string($config['username'])),
            escapeshellarg(TypeHelper::string($dsn['dbname'] ?? null)),
            escapeshellarg('xz'),
            escapeshellarg('gpg2'),
            escapeshellarg(TypeHelper::string($gpg['userId'])), // recipient (gpg)
            escapeshellarg('none'), // compress algo (gpg)
            escapeshellarg('AES256'), // cipher algo (gpg)
            escapeshellarg($outPath),
        );
        $env = [
            'PGPASSWORD' => TypeHelper::string($config['password']),
        ];
        $copies = [
            'CPATH',
            'JAVACONFDIRS',
            'LD_LIBRARY_PATH',
            'LIBRARY_PATH',
            'MANPATH',
            'PATH',
            'PKG_CONFIG_PATH',
            'XDG_CONFIG_DIRS',
            'XDG_DATA_DIRS',
        ];
        foreach ($copies as $key) {
            $value = TypeHelper::stringOrNull($_SERVER[$key] ?? null);
            if ($value !== null) {
                $env[$key] = $value;
            }
        }
        return [
            'cmdline' => $cmdline,
            'env' => $env,
        ];
    }

    /**
     * @return array<mixed>
     */
    private function parseDsn(string $dsn): array
    {
        $dsn = str_replace('pgsql:', '', $dsn);
        $dsn = str_replace(';', '&', $dsn);
        $opts = [];
        parse_str($dsn, $opts);
        return $opts;
    }
}
