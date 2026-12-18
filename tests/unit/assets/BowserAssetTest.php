<?php

declare(strict_types=1);

namespace tests\assets;

use Codeception\Test\Unit;
use FilesystemIterator;
use Override;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Yii;
use app\assets\BowserAsset;
use app\components\helpers\RandomId;
use yii\helpers\FileHelper;

use function dirname;
use function file_put_contents;
use function sort;
use function strlen;
use function substr;
use function sys_get_temp_dir;

/**
 * Tests the files of Bowser that BowserAsset publishes: the top-level JavaScript files and the license
 */
final class BowserAssetTest extends Unit
{
    private string $tempDir = '';
    private string|false $savedNodeAlias = false;

    #[Override]
    protected function _before(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/statink-test-' . RandomId::hex(16);

        // @node is defined only by the web config
        $this->savedNodeAlias = Yii::getAlias('@node', false);
        Yii::setAlias('@node', $this->tempDir . '/node_modules');
    }

    #[Override]
    protected function _after(): void
    {
        Yii::setAlias('@node', $this->savedNodeAlias === false ? null : $this->savedNodeAlias);
        FileHelper::removeDirectory($this->tempDir);
    }

    public function testPublishesOnlyUsableFiles(): void
    {
        $src = $this->tempDir . '/node_modules/bowser';
        foreach (['es5.js', 'bundled.js', 'bowser.mjs', 'index.d.ts', 'LICENSE', 'README.md', 'src/bowser.js', '.hidden.js'] as $file) {
            FileHelper::createDirectory(dirname("{$src}/{$file}"));
            file_put_contents("{$src}/{$file}", '');
        }

        $dst = $this->tempDir . '/published';
        FileHelper::copyDirectory($src, $dst, new BowserAsset()->publishOptions);

        $this->assertSame(['/LICENSE', '/bundled.js', '/es5.js'], $this->listFiles($dst));
    }

    /**
     * @return string[]
     */
    private function listFiles(string $dir): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST,
        );
        foreach ($iterator as $file) {
            if ($file instanceof SplFileInfo) {
                $files[] = substr($file->getPathname(), strlen($dir));
            }
        }
        sort($files);
        return $files;
    }
}
