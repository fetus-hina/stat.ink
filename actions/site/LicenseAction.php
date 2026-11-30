<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\site;

use Override;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Yii;
use cebe\markdown\GithubMarkdown as Markdown;
use stdClass;
use yii\helpers\Html;

use function array_merge;
use function call_user_func;
use function file_get_contents;
use function ltrim;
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

class LicenseAction extends SimpleAction
{
    private const CATEGORY_APP = 0;
    private const CATEGORY_COMPOSER = 1;
    private const CATEGORY_MANUAL = 1;
    private const CATEGORY_NPM = 1;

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
        $this->params['myself'] = (object)[
            'category' => null,
            'name' => Yii::$app->name,
            'html' => $this->loadPlain(Yii::getAlias('@app/LICENSE')),
        ];
        $this->params['depends'] = $this->loadDepends();
        return parent::run();
    }

    /**
     * @return stdClass[]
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
            function (stdClass $a, stdClass $b): int {
                if ($a->category !== $b->category) {
                    return $a->category <=> $b->category;
                }

                $aName = trim(preg_replace('/[^0-9A-Za-z]+/', ' ', $a->name));
                $aName2 = ltrim($aName, '@');
                $bName = trim(preg_replace('/[^0-9A-Za-z]+/', ' ', $b->name));
                $bName2 = ltrim($bName, '@');
                return strnatcasecmp($aName2, $bName2)
                    ?: strnatcasecmp($aName, $bName)
                    ?: strcmp($aName, $bName);
            },
        );
        return $ret;
    }

    /**
     * @return stdClass[]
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

            if (str_ends_with(strtolower($basename), '.md')) {
                $ret[] = (object)[
                    'category' => self::CATEGORY_MANUAL,
                    'name' => substr($basename, 0, strlen($basename) - 3),
                    'html' => $this->loadMarkdown($entry->getPathname()),
                ];
            } else {
                $ret[] = (object)[
                    'category' => self::CATEGORY_MANUAL,
                    'name' => $basename,
                    'html' => $this->loadPlain($entry->getPathname()),
                ];
            }
        }
        return $ret;
    }

    /**
     * @return stdClass[]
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
                fn (string $t): bool => (bool)preg_match('/copyright|licen[cs]e/i', $t),
            );
            if ($html) {
                $ret[] = (object)[
                    'category' => self::CATEGORY_COMPOSER,
                    'name' => substr($basename, 0, strlen($basename) - 12),
                    'html' => $html,
                ];
            }
        }

        return $ret;
    }

    /**
     * @return stdClass[]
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
                fn (string $t): bool => (bool)preg_match('/copyright|licen[cs]e/i', $t),
            );
            if ($html) {
                $ret[] = (object)[
                    'category' => self::CATEGORY_NPM,
                    'name' => substr($basename, 0, strlen($basename) - 12),
                    'html' => $html,
                ];
            }
        }

        return $ret;
    }

    private function loadPlain(string $path, ?callable $checker = null): ?string
    {
        $text = $this->loadFile($path, $checker);
        return $text !== null
            ? Html::tag('pre', Html::encode($text))
            : null;
    }

    private function loadMarkdown(string $path, ?callable $checker = null): ?string
    {
        $text = $this->loadFile($path, $checker);
        return $text !== null
            ? $this->mdParser->parse($text)
            : null;
    }

    private function loadFile(string $path, ?callable $checker): ?string
    {
        $text = file_get_contents($path, false);
        if ($text === false) {
            return null;
        }

        if ($checker && !call_user_func($checker, $text)) {
            return null;
        }
        return $text;
    }
}
