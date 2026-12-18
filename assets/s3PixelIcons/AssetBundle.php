<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets\s3PixelIcons;

use Override;
use Throwable;
use Yii;
use app\components\helpers\TypeHelper;
use yii\web\AssetBundle as BaseAssetBundle;
use yii\web\ServerErrorHttpException;

use function basename;
use function chdir;
use function dirname;
use function file_exists;
use function getcwd;
use function is_link;
use function symlink;

abstract class AssetBundle extends BaseAssetBundle
{
    /**
     * @var array<string, string|string[]>
     */
    public array $fileNameMap = [];

    /**
     * @var string[]
     */
    public array $dummyFiles = [];

    private bool $isDummyFilesProcessed = false;

    #[Override]
    public function init(): void
    {
        parent::init();

        if (!isset($this->publishOptions['afterCopy'])) {
            $this->publishOptions['afterCopy'] = $this->onAfterCopy(...);
        }
    }

    protected function onAfterCopy(string $from, string $to): void
    {
        Yii::beginProfile("onAfterCopy({$from}, {$to})", __METHOD__);
        try {
            $this->makeSymlinks($from, $to);

            if (!$this->isDummyFilesProcessed) {
                $this->makeDummyFiles($from, $to);
                $this->isDummyFilesProcessed = true;
            }
        } finally {
            Yii::endProfile("onAfterCopy({$from}, {$to})", __METHOD__);
        }
    }

    protected function makeSymlinks(string $from, string $to): void
    {
        Yii::beginProfile("makeSymlinks({$from}, {$to})", __METHOD__);
        try {
            $name = basename($to);
            $linkNames = $this->fileNameMap[$name] ?? null;

            if ($linkNames === null) {
                return;
            }

            foreach ((array)$linkNames as $linkName) {
                $this->makeSymlink(
                    dirname($to),
                    $name,
                    $linkName,
                );
            }
        } finally {
            Yii::endProfile("makeSymlinks({$from}, {$to})", __METHOD__);
        }
    }

    protected function makeDummyFiles(string $from, string $to): void
    {
        Yii::beginProfile("makeDummyFiles({$from}, {$to})", __METHOD__);
        try {
            if ($this->dummyFiles === []) {
                return;
            }

            $dummyLinkTo = TypeHelper::string(Yii::getAlias('@app/resources/stat.ink/1x1.png'));
            foreach ($this->dummyFiles as $dummyFile) {
                $this->makeSymlink(
                    dirname($to),
                    $dummyLinkTo,
                    $dummyFile,
                );
            }
        } finally {
            Yii::endProfile("makeDummyFiles({$from}, {$to})", __METHOD__);
        }
    }

    protected function makeSymlink(string $directory, string $from, string $to): void
    {
        Yii::beginProfile("symlink({$from}, {$to})", __METHOD__);
        try {
            $cwd = TypeHelper::string(getcwd());
            // phpcs:ignore Generic.PHP.NoSilencedErrors -- a directory that cannot be entered warns; the result tells it
            if (!@chdir($directory)) {
                throw new ServerErrorHttpException(
                    "Could not chdir to {$directory}",
                );
            }

            try {
                if (file_exists($to)) {
                    Yii::info("Skip create symlink: {$from} -> {$to} ({$directory})", __METHOD__);
                    return;
                }

                // マルチスレッドで実行した際にはここが失敗するらしいので、
                // 一旦例外を受け取ってから実際にリンクが張られているかどうかを確認する
                symlink($from, $to);

                Yii::info("Created symlink: {$from} -> {$to} ({$directory})", __METHOD__);
            } catch (Throwable $e) {
                if (!is_link($to)) {
                    throw $e;
                }
            } finally {
                // phpcs:ignore Generic.PHP.NoSilencedErrors -- the previous directory may be gone; nothing can be done
                @chdir($cwd);
            }
        } finally {
            Yii::endProfile("symlink({$from}, {$to})", __METHOD__);
        }
    }
}
