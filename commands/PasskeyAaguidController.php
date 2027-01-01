<?php

/**
 * @copyright Copyright (C) 2015-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use InvalidArgumentException;
use Override;
use Throwable;
use Yii;
use app\components\helpers\ConvenienceMetadata;
use app\components\helpers\TypeHelper;
use app\components\helpers\db\Now;
use app\enums\HttpStatus;
use app\enums\PasskeyAaguidSource;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\db\Connection;
use yii\helpers\FileHelper;
use yii\helpers\Json;
use yii\httpclient\Client as HttpClient;
use yii\httpclient\CurlTransport;

use function array_merge;
use function count;
use function dirname;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function fprintf;
use function fwrite;
use function http_build_query;
use function sprintf;
use function vfprintf;

use const LOCK_EX;
use const STDERR;

/**
 * Updates the names of the passkey providers from the FIDO Convenience
 * Metadata Service (C-MDS)
 *
 * C-MDS takes precedence: its names overwrite those of the legacy community list,
 * and the rows are marked "cmds". The rows of the legacy list ("community") stay only
 * for the AAGUIDs C-MDS lacks; the names it gave stay in data/passkey/legacy-aaguid.csv.
 * Run this at most once every 24 hours: C-MDS answers too frequent requests with
 * HTTP 429.
 *
 * @see https://github.com/fetus-hina/stat.ink/issues/2235
 */
final class PasskeyAaguidController extends Controller
{
    private const string SOURCE_URL = 'https://c-mds.fidoalliance.org/';
    private const string SERIAL_PATH = '@runtime/passkey-aaguid/cmds-serial.txt';

    #[Override]
    public $defaultAction = 'update';

    /**
     * @var bool Fetch the whole BLOB even if the local copy is the latest
     */
    public bool $force = false;

    #[Override]
    public function options($actionID)
    {
        return array_merge(parent::options($actionID), ['force']);
    }

    public function actionUpdate(): int
    {
        $serial = $this->force ? null : $this->readSerial();
        $blob = $this->fetchBlob($serial);
        if ($blob === false) {
            return ExitCode::UNSPECIFIED_ERROR;
        }

        if ($blob === null) {
            fwrite(STDERR, "Not modified; skipping update.\n");
            return ExitCode::OK;
        }

        try {
            ['serial' => $newSerial, 'names' => $names] = ConvenienceMetadata::parseBlob($blob);
        } catch (InvalidArgumentException $e) {
            // Keeps the stored data
            fprintf(STDERR, "Unexpected BLOB: %s\n", $e->getMessage());
            return ExitCode::UNSPECIFIED_ERROR;
        }

        if (!ConvenienceMetadata::isNewer($newSerial, $serial)) {
            // Keeps the stored data; --force applies it anyway
            fprintf(STDERR, "Got serial %d, not newer than %d; skipping update.\n", $newSerial, $serial);
            return ExitCode::OK;
        }

        $now = new Now();
        Yii::$app->db->transaction(function (Connection $db) use ($names, $now): void {
            foreach ($names as $aaguid => $name) {
                $this->upsertName($db, $aaguid, $name, $now);
            }
        });

        $this->writeSerial($newSerial);
        fprintf(STDERR, "Updated %d entries (serial %d).\n", count($names), $newSerial);

        return ExitCode::OK;
    }

    /**
     * @return mixed|false|null The decoded BLOB, null if not modified, or false on an error
     */
    private function fetchBlob(?int $serial): mixed
    {
        $url = $serial === null
            ? self::SOURCE_URL
            : self::SOURCE_URL . '?' . http_build_query(['localCopySerial' => $serial]);

        try {
            vfprintf(STDERR, "Downloading %s\n", [$url]);

            $client = Yii::createObject([
                'class' => HttpClient::class,
                'transport' => Yii::createObject(['class' => CurlTransport::class]),
            ]);
            $response = $client->createRequest()
                ->setOptions([
                    'timeout' => 60,
                    'userAgent' => sprintf(
                        'stat.ink/%s (+https://github.com/fetus-hina/stat.ink)',
                        Yii::$app->version,
                    ),
                    'followLocation' => true,
                    'maxRedirects' => 5,
                ])
                ->setMethod('get')
                ->setUrl($url)
                ->send();
            if (TypeHelper::int($response->statusCode) === HttpStatus::NotModified->value) {
                return null;
            }

            if (!$response->isOk) {
                fprintf(STDERR, "Fetch failed, HTTP %s\n", $response->statusCode);
                return false;
            }

            $blob = Json::decode($response->content, true);
            if ($blob === null) {
                // null means "not modified" to the caller
                fwrite(STDERR, "Fetch failed, empty response\n");
                return false;
            }

            return $blob;
        } catch (Throwable $e) {
            fprintf(STDERR, "Error: %s\n", $e->getMessage());
            return false;
        }
    }

    private function readSerial(): ?int
    {
        $path = Yii::getAlias(self::SERIAL_PATH);
        if (!file_exists($path)) {
            return null;
        }

        $content = file_get_contents($path);

        // Fetches the whole BLOB again if the file is broken
        return $content === false ? null : ConvenienceMetadata::parseSerial($content);
    }

    private function writeSerial(int $serial): void
    {
        $path = Yii::getAlias(self::SERIAL_PATH);
        FileHelper::createDirectory(dirname($path));
        if (file_put_contents($path, "{$serial}\n", LOCK_EX) === false) {
            // The data is stored; the next run fetches the whole BLOB again
            fwrite(STDERR, "Unable to write {$path}\n");
        }
    }

    private function upsertName(Connection $db, string $aaguid, string $name, Now $now): void
    {
        // C-MDS takes precedence: overwrites the rows of the legacy list, too
        $sql =
            'INSERT INTO {{%passkey_aaguid}} ' .
            '([[aaguid]], [[name]], [[source]], [[created_at]], [[updated_at]]) ' .
            "VALUES (:aaguid, :name, :source, {$now}, {$now}) " .
            'ON CONFLICT ([[aaguid]]) DO UPDATE SET ' .
            '[[name]] = {{excluded}}.[[name]], ' .
            '[[source]] = {{excluded}}.[[source]], ' .
            '[[updated_at]] = {{excluded}}.[[updated_at]] ' .
            'WHERE {{%passkey_aaguid}}.[[name]] IS DISTINCT FROM {{excluded}}.[[name]] ' .
            'OR {{%passkey_aaguid}}.[[source]] IS DISTINCT FROM {{excluded}}.[[source]]';

        $db->createCommand($sql, [
            ':aaguid' => $aaguid,
            ':name' => $name,
            ':source' => PasskeyAaguidSource::Cmds->value,
        ])->execute();
    }
}
