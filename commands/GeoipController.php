<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use Exception;
use Override;
use RuntimeException;
use Throwable;
use Yii;
use app\components\helpers\GeoipCipher;
use app\components\helpers\Resource;
use app\components\helpers\ShellCommand;
use yii\console\Controller;
use yii\helpers\FileHelper;
use yii\httpclient\Client as HttpClient;
use yii\httpclient\CurlTransport;
use yii\httpclient\Exception as HttpClientException;

use function array_map;
use function basename;
use function bin2hex;
use function dirname;
use function escapeshellarg;
use function fclose;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function filesize;
use function fopen;
use function fprintf;
use function fwrite;
use function getenv;
use function http_build_query;
use function implode;
use function ini_get;
use function ini_parse_quantity;
use function ini_set;
use function is_file;
use function is_readable;
use function is_string;
use function is_writable;
use function preg_last_error_msg;
use function preg_replace_callback;
use function random_bytes;
use function rename;
use function rtrim;
use function sprintf;
use function str_repeat;
use function strlen;
use function unlink;
use function vfprintf;
use function vsprintf;

use const STDERR;

final class GeoipController extends Controller
{
    protected const string BASE_DIR = '@app/data/GeoIP';
    protected const string ENCRYPTED_FILE = '@app/data/geoip-encrypted/GeoLite2-City.tar.xz.enc';
    protected const string SECRET_FILE = '@app/config/geoip-secret.php';

    /**
     * The files of BASE_DIR stored in the encrypted archive
     */
    protected const array ARCHIVE_FILES = [
        'COPYRIGHT.txt',
        'GeoLite2-City.mmdb',
        'LICENSE.txt',
    ];

    /**
     * Binds the encrypted data to this archive
     */
    protected const string ARCHIVE_CONTEXT = 'GeoLite2-City.tar.xz';

    #[Override]
    public $defaultAction = 'update';

    // https://dev.maxmind.com/geoip/geoipupdate/#Direct_Downloads
    /**
     * @var array<string, array{url: string, files: string[]}>
     */
    protected array $saveFiles;

    #[Override]
    public function init(): void
    {
        parent::init();

        if (!isset($this->saveFiles)) {
            $this->saveFiles = [
                'GeoLite2-City.tar.gz' => [
                    'url' => vsprintf('%s?%s', [
                        'https://download.maxmind.com/app/geoip_download',
                        http_build_query([
                            'edition_id' => 'GeoLite2-City',
                            'license_key' => '[GEOIP_LICENSE_KEY]',
                            'suffix' => 'tar.gz',
                        ]),
                    ]),
                    'files' => [
                        'COPYRIGHT.txt',
                        'GeoLite2-City.mmdb',
                        'LICENSE.txt',
                    ],
                ],
            ];
        }
    }

    public function actionUpdate(): int
    {
        return $this->updateFiles() ? 0 : 1;
    }

    /**
     * Encrypts the downloaded database into ENCRYPTED_FILE, which is committed to the repository
     */
    public function actionEncrypt(): int
    {
        // The whole archive (about 20 MiB) is held in memory, twice or more
        $this->raiseMemoryLimit('512M');

        $secret = $this->getSecret();
        if ($secret === null) {
            vfprintf(STDERR, "The secret is not configured. Create %s (./yii secret/geoip).\n", [
                Yii::getAlias(static::SECRET_FILE),
            ]);
            return 1;
        }

        $baseDir = rtrim((string)Yii::getAlias(static::BASE_DIR), '/');
        foreach (self::ARCHIVE_FILES as $fileName) {
            if (!file_exists($baseDir . '/' . $fileName)) {
                fwrite(STDERR, "{$baseDir}/{$fileName} does not exist. Run ./yii geoip/update first.\n");
                return 1;
            }
        }

        $outPath = (string)Yii::getAlias(static::ENCRYPTED_FILE);
        if (!FileHelper::createDirectory(dirname($outPath), 0755, true)) {
            fwrite(STDERR, "Failed to create the directory.\n");
            return 1;
        }

        // The temporary files go however this ends; the one renamed into place is gone by then
        $archiveFile = new Resource($outPath . '.archive.tmp', self::removeFile(...));
        $tmpFile = new Resource($outPath . '.tmp', self::removeFile(...));
        try {
            fwrite(STDERR, "Creating the archive\n");
            $cmdline = vsprintf('/usr/bin/env %s -cJf %s --owner=0 --group=0 --numeric-owner -C %s %s', [
                escapeshellarg('tar'),
                escapeshellarg($archiveFile->get()),
                escapeshellarg($baseDir),
                implode(' ', array_map(escapeshellarg(...), self::ARCHIVE_FILES)),
            ]);
            if (!ShellCommand::run($cmdline)->isSuccessful()) {
                fwrite(STDERR, "Archive error. cmdline={$cmdline}\n");
                return 1;
            }

            fwrite(STDERR, "Encrypting the archive\n");
            $archive = file_get_contents($archiveFile->get());
            if ($archive === false) {
                fwrite(STDERR, "Failed to read the archive.\n");
                return 1;
            }

            $encrypted = GeoipCipher::encrypt($archive, $secret, static::ARCHIVE_CONTEXT);
            unset($archive);

            // Make sure that it can be decrypted before replacing the committed file
            GeoipCipher::decrypt($encrypted, $secret, static::ARCHIVE_CONTEXT);

            if (file_put_contents($tmpFile->get(), $encrypted) !== strlen($encrypted) || !rename($tmpFile->get(), $outPath)) {
                fwrite(STDERR, "Failed to write {$outPath}\n");
                return 1;
            }

            vfprintf(STDERR, "Encrypted to %s (%d bytes)\n", [
                $outPath,
                strlen($encrypted),
            ]);
            return 0;
        } catch (Throwable $e) {
            fprintf(STDERR, "Catch an Exception! (%s)\n", $e->getMessage());
            return 1;
        }
    }

    /**
     * Decrypts ENCRYPTED_FILE into BASE_DIR if the secret is configured
     *
     * In the production environment, the secret is required, because the decrypted database is
     * the only source of the GeoIP database there.
     */
    public function actionDecrypt(): int
    {
        // The whole archive (about 20 MiB) is held in memory, twice or more
        $this->raiseMemoryLimit('512M');

        $secret = $this->getSecret();
        if ($secret === null) {
            if (YII_ENV_PROD) {
                vfprintf(STDERR, "The secret is not configured. Place %s to decrypt the GeoIP database.\n", [
                    Yii::getAlias(static::SECRET_FILE),
                ]);
                return 1;
            }

            fwrite(STDERR, "The secret is not configured. Skip decrypting the GeoIP database.\n");
            return 0;
        }

        $encryptedPath = (string)Yii::getAlias(static::ENCRYPTED_FILE);
        $baseDir = rtrim((string)Yii::getAlias(static::BASE_DIR), '/');
        if (!FileHelper::createDirectory($baseDir, 0755, true)) {
            fwrite(STDERR, "Failed to create the directory.\n");
            return 1;
        }

        // Extract into a sibling directory, and then move the files, so that the application does
        // not see partially written files
        $workDir = new Resource(
            vsprintf('%s.%s.tmp', [$baseDir, bin2hex(random_bytes(8))]),
            self::removeDirectory(...),
        );
        try {
            fwrite(STDERR, "Decrypting {$encryptedPath}\n");
            $encrypted = is_file($encryptedPath) && is_readable($encryptedPath)
                ? file_get_contents($encryptedPath)
                : false;
            if ($encrypted === false) {
                fwrite(STDERR, "Failed to read {$encryptedPath}\n");
                return 1;
            }

            $archive = GeoipCipher::decrypt($encrypted, $secret, static::ARCHIVE_CONTEXT);
            unset($encrypted);

            if (!FileHelper::createDirectory($workDir->get(), 0755, true)) {
                fwrite(STDERR, "Failed to create the directory.\n");
                return 1;
            }

            $archivePath = $workDir->get() . '/archive.tar.xz';
            if (file_put_contents($archivePath, $archive) !== strlen($archive)) {
                fwrite(STDERR, "Failed to write the archive.\n");
                return 1;
            }
            unset($archive);

            $cmdline = vsprintf('/usr/bin/env %s -xJf %s --no-same-owner -C %s %s', [
                escapeshellarg('tar'),
                escapeshellarg($archivePath),
                escapeshellarg($workDir->get()),
                implode(' ', array_map(escapeshellarg(...), self::ARCHIVE_FILES)),
            ]);
            if (!ShellCommand::run($cmdline)->isSuccessful()) {
                fwrite(STDERR, "Extract error. cmdline={$cmdline}\n");
                return 1;
            }

            // Check everything before moving any file, so that a failure does not leave the old
            // and new files mixed
            if (!is_writable($baseDir)) {
                fwrite(STDERR, "{$baseDir} is not writable.\n");
                return 1;
            }

            foreach (self::ARCHIVE_FILES as $fileName) {
                if (!is_file($workDir->get() . '/' . $fileName)) {
                    fwrite(STDERR, "{$fileName} is not found in the archive.\n");
                    return 1;
                }
            }

            foreach (self::ARCHIVE_FILES as $fileName) {
                if (!rename($workDir->get() . '/' . $fileName, $baseDir . '/' . $fileName)) {
                    fwrite(STDERR, "Failed to move {$fileName} into {$baseDir}\n");
                    return 1;
                }
            }

            fwrite(STDERR, "Decrypted the GeoIP database into {$baseDir}\n");
            return 0;
        } catch (Throwable $e) {
            fprintf(STDERR, "Catch an Exception! (%s)\n", $e->getMessage());
            return 1;
        }
    }

    /**
     * Raises the memory limit, but never lowers it (e.g. when it is unlimited)
     */
    private function raiseMemoryLimit(string $limit): void
    {
        $current = ini_get('memory_limit');
        if ($current === '-1') {
            return;
        }

        if (ini_parse_quantity($current) < ini_parse_quantity($limit)) {
            ini_set('memory_limit', $limit);
        }
    }

    private function getSecret(): ?string
    {
        $path = (string)Yii::getAlias(static::SECRET_FILE);
        if (!file_exists($path)) {
            return null;
        }

        $secret = require $path;
        return is_string($secret) && $secret !== '' ? $secret : null;
    }

    protected function updateFiles(): bool
    {
        $success = true;
        foreach ($this->saveFiles as $tgzFileName => $info) {
            $tgzFilePath = rtrim(Yii::getAlias(static::BASE_DIR), '/') . '/' . $tgzFileName;
            if (!$this->downloadFile($this->rewriteEnvValue($info['url']), $tgzFilePath)) {
                $success = false;
                continue;
            }

            if (!$this->extractFiles($tgzFilePath, $info['files'])) {
                $success = false;
                continue;
            }
        }
        return $success;
    }

    protected function downloadFile(string $url, string $savePath, int $threshold = 1): bool
    {
        try {
            $saveDir = dirname($savePath);
            if (!file_exists($saveDir)) {
                fwrite(STDERR, "Creating directory {$saveDir}\n");
                if (!FileHelper::createDirectory($saveDir, 0755, true)) {
                    fwrite(STDERR, "Failed to create the directory.\n");
                    return false;
                }
            }

            if (file_exists($savePath)) {
                vfprintf(STDERR, "Removing old file %s\n", [
                    basename($savePath),
                ]);

                // phpcs:ignore Generic.PHP.NoSilencedErrors -- a file that cannot be removed warns; the result tells it
                if (!@unlink($savePath)) {
                    fwrite(STDERR, "Failed to remove the old file.\n");
                    return false;
                }
            }

            $maskedUrl = preg_replace_callback(
                '/\b(license_key=)([^&]+)/',
                static fn (array $match): string => $match[1] . str_repeat('*', strlen($match[2])),
                $url,
            );
            vfprintf(STDERR, "Downloading %s from %s\n", [
                basename($savePath),
                $maskedUrl,
            ]);

            if (!$this->downloadTo($url, $savePath)) {
                fwrite(STDERR, "Could not download from {$maskedUrl}\n");
                if (file_exists($savePath)) {
                    unlink($savePath);
                }
                return false;
            }

            fwrite(STDERR, "Downloaded the file.\n");
            if (filesize($savePath) < $threshold) {
                vfprintf(STDERR, "It's too small! (actual) %d < (needed) %d\n", [
                    filesize($savePath),
                    $threshold,
                ]);
                return false;
            }

            vfprintf(STDERR, "File size is %d\n", [
                filesize($savePath),
            ]);

            return true;
        } catch (Throwable $e) {
            fprintf(STDERR, "Catch an Exception! (%s)\n", $e->getMessage());
            return false;
        }
    }

    /**
     * @param string[] $files
     */
    protected function extractFiles(string $archivePath, array $files): bool
    {
        vfprintf(STDERR, "Extracting files from %s (files: %s)\n", [
            basename($archivePath),
            implode(', ', $files),
        ]);

        $cmdline = vsprintf('/usr/bin/env %s -zxf %s --strip=1 --no-same-owner --wildcards -C %s %s', [
            escapeshellarg('tar'),
            escapeshellarg($archivePath),
            escapeshellarg(rtrim(Yii::getAlias(static::BASE_DIR), '/')),
            implode(' ', array_map(
                static fn (string $fileName): string => escapeshellarg('*/' . $fileName),
                $files,
            )),
        ]);
        if (!ShellCommand::run($cmdline)->isSuccessful()) {
            fwrite(STDERR, "Extract error. cmdline={$cmdline}\n");
            return false;
        }

        fwrite(STDERR, "Extracted.\n");
        return true;
    }

    protected function rewriteEnvValue(string $text): string
    {
        return preg_replace_callback(
            '/(?:\[|%5[bB])([0-9A-Z_]+)(?:\]|%5[dD])/',
            static function (array $match): string {
                $envName = $match[1];
                $value = getenv($envName);
                if ($value === false) {
                    throw new Exception(vsprintf('The environment variable `%s` is not defined.', [
                        $envName,
                    ]));
                }

                return $value;
            },
            $text,
        ) ?? throw new RuntimeException(preg_last_error_msg());
    }

    private function downloadTo(string $url, string $savePath): bool
    {
        $fh = fopen($savePath, 'wb');
        if ($fh === false) {
            return false;
        }

        try {
            $client = Yii::createObject([
                'class' => HttpClient::class,
                'transport' => Yii::createObject(['class' => CurlTransport::class]),
            ]);
            $response = $client->createRequest()
                ->setOptions([
                    'timeout' => 600,
                    'userAgent' => sprintf(
                        'stat.ink/%s (+https://github.com/fetus-hina/stat.ink)',
                        Yii::$app->version,
                    ),
                    'followLocation' => true,
                    'maxRedirects' => 5,
                ])
                ->setMethod('get')
                ->setUrl($url)
                ->setOutputFile($fh)
                ->send();

            return $response->isOk;
        } catch (HttpClientException $e) {
            fprintf(STDERR, "Request failed: %s\n", $e->getMessage());
            return false;
        } finally {
            fclose($fh);
        }
    }

    private static function removeFile(string $path): void
    {
        if (file_exists($path)) {
            unlink($path);
        }
    }

    private static function removeDirectory(string $path): void
    {
        if (file_exists($path)) {
            FileHelper::removeDirectory($path);
        }
    }
}
