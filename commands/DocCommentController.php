<?php

/**
 * @copyright Copyright (C) 2024-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use DirectoryIterator;
use Override;
use RuntimeException;
use SebastianBergmann\Diff\Differ;
use SebastianBergmann\Diff\Output\StrictUnifiedDiffOutputBuilder;
use Yii;
use app\components\helpers\GitHelper;
use app\components\helpers\TypeHelper;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

use function array_map;
use function dirname;
use function file_get_contents;
use function file_put_contents;
use function implode;
use function in_array;
use function ltrim;
use function preg_last_error_msg;
use function preg_quote;
use function preg_replace_callback;
use function rtrim;
use function str_ends_with;
use function str_starts_with;
use function vsprintf;

final class DocCommentController extends Controller
{
    #[Override]
    public $defaultAction = 'rewrite-php';

    #[Override]
    public function init(): void
    {
        parent::init();

        Yii::$app->timeZone = 'Asia/Tokyo';
    }

    public function actionRewritePhp(): int
    {
        $this->rewritePhpRecursive(dirname(__DIR__), '');
        $this->rewritePhpRecursive(dirname(__DIR__) . '/messages/ja', 'messages/ja');

        return ExitCode::OK;
    }

    public function actionRewriteModels(): int
    {
        $this->rewritePhpRecursive(dirname(__DIR__) . '/models', 'models');

        return ExitCode::OK;
    }

    private function rewritePhpRecursive(string $dir, string $relPath): void
    {
        $it = new DirectoryIterator($dir);
        foreach ($it as $entry) {
            if ($entry->isDot()) {
                continue;
            }

            if ($entry->isDir()) {
                if (
                    $dir === dirname(__DIR__) &&
                    in_array(
                        $entry->getFilename(),
                        [
                            'bin',
                            'data',
                            'deploy',
                            'doc',
                            'docker',
                            'messages',
                            'migrations',
                            'node_modules',
                            'resources',
                            'runtime',
                            'tests',
                            'utils.internal',
                            'vendor',
                            'web',
                        ],
                        true,
                    )
                ) {
                    continue;
                }

                $this->rewritePhpRecursive(
                    $entry->getPathname(),
                    ltrim($relPath . '/' . $entry->getFilename(), '/'),
                );
            } elseif ($entry->isFile() && str_ends_with($entry->getFilename(), '.php')) {
                $fileRelPath = ltrim($relPath . '/' . $entry->getFilename(), '/');
                if ($fileRelPath === 'requirements.php') {
                    continue;
                }

                $this->rewritePhpFile($entry->getPathname(), $fileRelPath);
            }
        }
    }

    private function rewritePhpFile(string $path, string $relPath): void
    {
        $file = TypeHelper::string(file_get_contents($path));
        if (!str_starts_with($file, '<?php')) {
            echo "Skip: {$path}\n";
            return;
        }

        $docComment = $this->makeDocComment($path);

        $regexPhpOpenTag = preg_quote('<?php', '/') . '[\x20-\x7e]*\n+';
        $regexDocComment = preg_quote('/**', '/') . '.*?' . preg_quote('*/', '/') . '\n*';
        $regex = "/^({$regexPhpOpenTag})(?:{$regexDocComment})?/s";

        $newFile = rtrim(
            preg_replace_callback(
                $regex,
                static fn (array $match): string => rtrim($match[1]) . "\n\n{$docComment}\n\n",
                $file,
                1,
            ) ?? throw new RuntimeException(preg_last_error_msg()),
        ) . "\n";
        if ($file === $newFile) {
            echo Console::ansiFormat($relPath, [Console::FG_GREY]) . "\n";
            return;
        }

        echo Console::ansiFormat($relPath, [Console::FG_PURPLE]) . "\n";
        $differ = new Differ(
            new StrictUnifiedDiffOutputBuilder([
                'fromFile' => "a/{$relPath}",
                'toFile' => "b/{$relPath}",
            ]),
        );
        echo $differ->diff($file, $newFile) . "\n";

        file_put_contents($path, $newFile);
    }

    private function makeDocComment(string $path): string
    {
        $lines = [
            vsprintf('@copyright Copyright (C) %s AIZAWA Hina', [
                GitHelper::getCopyrightYear($path),
            ]),
            '@license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT',
        ];

        return "/**\n" .
            implode("\n", array_map(static fn (string $line): string => " * {$line}", $lines)) .
            "\n */";
    }
}
