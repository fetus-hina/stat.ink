<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\jobs;

use Override;
use Yii;
use app\components\helpers\ShellCommand;
use yii\base\BaseObject;
use yii\helpers\FileHelper;
use yii\queue\JobInterface;

use function dirname;
use function escapeshellarg;
use function file_exists;
use function unlink;
use function vsprintf;

final class ImageOptimizeJob extends BaseObject implements JobInterface
{
    use JobPriority;

    public ?string $inPath = null;
    public ?string $outPath = null;

    #[Override]
    public function execute($queue): void
    {
        $inPath = $this->inPath;
        $outPath = $this->outPath;
        if ($inPath === null || $outPath === null) {
            Yii::error('The input or output path is not set.', __METHOD__);
            return;
        }

        if (!file_exists($inPath)) {
            Yii::error("File {$inPath} does not exist.", __METHOD__);
            return;
        }

        if (file_exists($outPath)) {
            Yii::error("File {$outPath} already exists.", __METHOD__);
            return;
        }

        if (!FileHelper::createDirectory(dirname($outPath))) {
            Yii::error('Could not create directory ' . dirname($outPath), __METHOD__);
            return;
        }

        $cmdline = vsprintf('/usr/bin/env optipng --quiet -strip all -o7 -out %s %s', [
            escapeshellarg($outPath),
            escapeshellarg($inPath),
        ]);
        if (!ShellCommand::run($cmdline)->isSuccessful()) {
            Yii::error('Optimize failed', __METHOD__);
            return;
        }
        // phpcs:ignore Generic.PHP.NoSilencedErrors -- an input that cannot be removed stays; the output is ready
        @unlink($inPath);
    }
}
