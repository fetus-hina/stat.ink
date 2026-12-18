<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\site;

use Closure;
use Override;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use Yii;
use app\actions\site\license\License;
use cebe\markdown\GithubMarkdown as Markdown;
use yii\helpers\Html;

use function array_merge;
use function file_get_contents;
use function preg_match;
use function preg_replace;
use function str_ends_with;
use function str_starts_with;
use function strcmp;
use function strlen;
use function strnatcasecmp;
use function strtolower;
use function substr;
use function trim;
use function usort;

final class LicenseAction extends SimpleAction
{
    #[Override]
    public string|false $view = 'license';
    private Markdown $mdParser;

    #[Override]
    public function init(): void
    {
        $this->mdParser = new Markdown();
        $this->mdParser->html5 = true;
        parent::init();
    }

    #[Override]
    public function run(): string
    {
        $this->params['myself'] = new License(
            name: Yii::$app->name,
            html: $this->loadPlain(Yii::getAlias('@app/LICENSE'))
                ?? throw new RuntimeException('Failed to read the license of the app'),
        );
        $this->params['depends'] = $this->loadDepends();
        return parent::run();
    }

    /**
     * @return list<License>
     */
    private function loadDepends(): array
    {
        $ret = array_merge(
            $this->loadComposerDepends(),
            $this->loadManualLicenses(),
            $this->loadNpmDepends(),
        );
        usort(
            $ret,
            // The dependencies of all the package managers are listed together by their names
            static function (License $a, License $b): int {
                $aName = trim(
                    preg_replace('/[^0-9A-Za-z]+/', ' ', $a->name)
                        ?? throw new RuntimeException('Failed to normalize the name'),
                );
                $bName = trim(
                    preg_replace('/[^0-9A-Za-z]+/', ' ', $b->name)
                        ?? throw new RuntimeException('Failed to normalize the name'),
                );
                return strnatcasecmp($aName, $bName)
                    ?: strcmp($a->name, $b->name);
            },
        );
        return $ret;
    }

    /**
     * @return list<License>
     */
    private function loadManualLicenses(): array
    {
        $basedir = Yii::getAlias('@app/data/licenses/');
        $ret = [];
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($basedir),
        );
        foreach ($it as $entry) {
            if (!$entry instanceof SplFileInfo || !$entry->isFile()) {
                continue;
            }

            $pathname = $entry->getPathname();
            if (!str_starts_with($pathname, $basedir)) {
                continue;
            }
            $basename = substr($pathname, strlen($basedir));

            // Skip a file that could not be read, as for the other packages
            if (str_ends_with(strtolower($basename), '.md')) {
                $html = $this->loadMarkdown($entry->getPathname());
                if ($html !== null) {
                    $ret[] = new License(
                        name: substr($basename, 0, strlen($basename) - 3),
                        html: $html,
                    );
                }
            } else {
                $html = $this->loadPlain($entry->getPathname());
                if ($html !== null) {
                    $ret[] = new License(
                        name: $basename,
                        html: $html,
                    );
                }
            }
        }
        return $ret;
    }

    /**
     * @return list<License>
     */
    private function loadComposerDepends(): array
    {
        $basedir = Yii::getAlias('@app/data/licenses-composer/');
        $ret = [];
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($basedir),
        );
        foreach ($it as $entry) {
            if (!$entry instanceof SplFileInfo || !$entry->isFile()) {
                continue;
            }

            $pathname = $entry->getPathname();
            if (!str_starts_with($pathname, $basedir)) {
                continue;
            }
            if (!str_ends_with($pathname, '-LICENSE.txt')) {
                continue;
            }

            $basename = substr($pathname, strlen($basedir));
            $html = $this->loadPlain(
                $entry->getPathname(),
                static fn (string $t): bool => (bool)preg_match('/copyright|licen[cs]e/i', $t),
            );
            if ($html !== null) {
                $ret[] = new License(
                    name: substr($basename, 0, strlen($basename) - 12),
                    html: $html,
                );
            }
        }

        return $ret;
    }

    /**
     * @return list<License>
     */
    private function loadNpmDepends(): array
    {
        $basedir = Yii::getAlias('@app/data/licenses-npm/');
        $ret = [];
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($basedir),
        );
        foreach ($it as $entry) {
            if (!$entry instanceof SplFileInfo || !$entry->isFile()) {
                continue;
            }

            $pathname = $entry->getPathname();
            if (!str_starts_with($pathname, $basedir)) {
                continue;
            }
            if (!str_ends_with($pathname, '-LICENSE.txt')) {
                continue;
            }

            $basename = substr($pathname, strlen($basedir));
            $html = $this->loadPlain(
                $entry->getPathname(),
                static fn (string $t): bool => (bool)preg_match('/copyright|licen[cs]e/i', $t),
            );
            if ($html !== null) {
                $ret[] = new License(
                    name: substr($basename, 0, strlen($basename) - 12),
                    html: $html,
                );
            }
        }

        return $ret;
    }

    /**
     * @param (Closure(string): bool)|null $checker
     */
    private function loadPlain(string $path, ?Closure $checker = null): ?string
    {
        $text = $this->loadFile($path, $checker);
        return $text !== null
            ? Html::tag('pre', Html::encode($text))
            : null;
    }

    /**
     * @param (Closure(string): bool)|null $checker
     */
    private function loadMarkdown(string $path, ?Closure $checker = null): ?string
    {
        $text = $this->loadFile($path, $checker);
        return $text !== null
            ? $this->mdParser->parse($text)
            : null;
    }

    /**
     * @param (Closure(string): bool)|null $checker
     */
    private function loadFile(string $path, ?Closure $checker): ?string
    {
        $text = file_get_contents($path, false);
        if ($text === false) {
            return null;
        }

        if ($checker !== null && $checker($text) !== true) {
            return null;
        }
        return $text;
    }
}
