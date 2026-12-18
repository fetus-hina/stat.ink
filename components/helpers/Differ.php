<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use NoDiscard;
use RuntimeException;
use Yii;

use function escapeshellarg;
use function file_exists;
use function file_put_contents;
use function implode;
use function mkdir;
use function sprintf;
use function str_starts_with;
use function tempnam;
use function unlink;

final class Differ
{
    public static function diff(
        string $before,
        string $after,
        string $nameBefore = 'old',
        string $nameAfter = 'new',
    ): ?string {
        $fBefore = self::createTmpFile($before);
        $fAfter = self::createTmpFile($after);
        $cmdline = sprintf(
            '/usr/bin/env %s -u -d -- %s %s',
            escapeshellarg('diff'),
            escapeshellarg($fBefore->get()),
            escapeshellarg($fAfter->get()),
        );
        $result = ShellCommand::run($cmdline);
        $lines = $result->lines;
        if ($result->status !== 1) {
            if ($result->status === 0) {
                return null;
            }
            throw new RuntimeException('Could not create diff');
        }

        if (
            isset($lines[0])
            && str_starts_with($lines[0], '--- ')
            && isset($lines[1])
            && str_starts_with($lines[1], '+++ ')
        ) {
            $time = DateTimeHelper::utcNow()->format('Y-m-d H:i:s') . '.000000000 +0000';
            $lines[0] = "--- $nameBefore\t$time";
            $lines[1] = "+++ $nameAfter\t$time";
        }
        return implode("\n", $lines);
    }

    /**
     * @return Resource<string>
     */
    #[NoDiscard('the returned Resource undoes its work when it is dropped')]
    private static function createTmpFile(string $data): Resource
    {
        $directory = Yii::getAlias('@app/runtime/diff');
        if (!file_exists($directory)) {
            if (!mkdir($directory, 0700, true)) {
                throw new RuntimeException('Could not create temporary directory');
            }
        }
        $path = tempnam($directory, 'diff-');
        if ($path === false) {
            throw new RuntimeException('Could not create temporary file');
        }
        $ret = new Resource(
            $path,
            static function ($path): void {
                if (file_exists($path)) {
                    unlink($path);
                }
            },
        );
        if (file_put_contents($path, $data) === false) {
            throw new RuntimeException('Could not write to temporary file');
        }
        return $ret;
    }
}
