<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands\i18n;

use FilesystemIterator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Yii;
use app\components\helpers\TypeHelper;
use app\components\i18n\IcuMessageChecker;
use app\components\i18n\TranslationArgumentCollector;
use app\components\i18n\TranslationCallExtractor;
use app\components\i18n\TranslationKeyChecker;
use yii\base\Action;
use yii\base\InvalidConfigException;
use yii\console\ExitCode;
use yii\i18n\PhpMessageSource;

use function array_filter;
use function array_intersect;
use function array_map;
use function array_unique;
use function array_values;
use function basename;
use function count;
use function dirname;
use function file_exists;
use function file_get_contents;
use function fprintf;
use function glob;
use function in_array;
use function is_array;
use function is_string;
use function str_contains;
use function str_replace;
use function strlen;
use function substr;
use function usort;

use const STDERR;
use const STDOUT;

/**
 * Checks the translation catalogs
 *
 * 1. Every `Yii::t('app*', '...')` message exists in the Japanese catalog.
 *    The Japanese catalogs are the master: `./yii i18n/messages` copies their
 *    keys to the other languages. A missing key does not raise any error at
 *    runtime; Yii just shows the source (English) text, so it is easily
 *    overlooked.
 * 2. Every translation is a valid ICU message and keeps the placeholders of its
 *    source message. A translation may also use params that are not in the
 *    source message, if all the callers pass them (e.g., a raw number for the
 *    plural form of a formatted value). Calls whose category is not a literal
 *    (e.g., wrappers like `$t()` in `views/email`) are not taken into account.
 */
final class CheckKeysAction extends Action
{
    private const string MASTER_LANGUAGE = 'ja';

    private const array EXCLUDE_DIRS = [
        '.git',
        'messages',
        'node_modules',
        'runtime',
        'tests',
        'vendor',
        'web',
    ];

    /**
     * Translations that intentionally drop a placeholder
     */
    private const array ICU_CHECK_EXCEPTIONS = [
        // Splatoon 1 Splatfest titles; the French titles do not include the team name
        'fr/fest.php' => [
            '{0} Champion',
            '{0} Defender',
            '{0} Fanboy',
            '{0} Fiend',
            '{0} King',
            '{1} Champion',
            '{1} Defender',
            '{1} Fangirl',
            '{1} Fiend',
            '{1} Queen',
        ],
    ];

    public function run(): int
    {
        $root = (string)Yii::getAlias('@app');

        $calls = [];
        $dynamicCalls = [];
        foreach ($this->findPhpFiles($root) as $path) {
            $result = TranslationCallExtractor::extract((string)file_get_contents($path));
            $relPath = substr($path, strlen($root) + 1);
            foreach ($result['calls'] as $call) {
                $calls[] = $call + ['file' => $relPath];
            }
            foreach ($result['dynamic'] as $call) {
                $dynamicCalls[] = $call;
            }
        }

        $categories = array_unique(array_map(static fn (array $c): string => $c['category'], $calls));
        $missing = TranslationKeyChecker::findMissing($calls, $this->loadCatalogs($categories));
        usort(
            $missing,
            static fn (array $a, array $b): int => [$a['file'], $a['line']] <=> [$b['file'], $b['line']],
        );

        foreach ($missing as $m) {
            fprintf(
                STDOUT,
                "%s:%d: [%s] %s (%s)\n",
                TypeHelper::string($m['file']),
                TypeHelper::int($m['line']),
                $m['category'],
                $m['message'],
                $m['reason']->value,
            );
        }

        fprintf(
            STDERR,
            "Checked %d calls, %d missing. %d calls with non-literal arguments were skipped.\n",
            count($calls),
            count($missing),
            count($dynamicCalls),
        );

        $icuIssueCount = $this->checkIcuMessages($root, $this->collectArguments($calls, $dynamicCalls));

        return $missing !== [] || $icuIssueCount > 0 ? ExitCode::DATAERR : ExitCode::OK;
    }

    /**
     * @param list<array{category: string, message: string, arguments: list<string>|null, ...}> $calls
     * @param list<array{line: int, category: string|null}> $dynamicCalls
     * @return array<string, array<string, list<string>>> catalog file name => message => names
     */
    private function collectArguments(array $calls, array $dynamicCalls): array
    {
        $results = [];
        foreach (TranslationArgumentCollector::collect($calls, $dynamicCalls) as $category => $messages) {
            $path = $this->getCatalogPath($category);
            if ($path === null) {
                continue;
            }

            // Categories sharing a catalog file must agree
            $file = basename($path);
            foreach ($messages as $message => $names) {
                $results[$file][$message] = isset($results[$file][$message])
                    ? array_values(array_intersect($results[$file][$message], $names))
                    : $names;
            }
        }
        return $results;
    }

    /**
     * @param array<string, array<string, list<string>>> $arguments catalog file name => message => names
     */
    private function checkIcuMessages(string $root, array $arguments): int
    {
        $messageCount = 0;
        $issueCount = 0;
        foreach ((array)glob($root . '/messages/*/*.php') as $path) {
            $language = basename(dirname((string)$path));
            $catalog = require $path;
            if (!is_array($catalog)) {
                continue;
            }

            $relPath = substr((string)$path, strlen($root) + 1);
            $exceptions = self::ICU_CHECK_EXCEPTIONS[$language . '/' . basename((string)$path)] ?? [];
            $fileArguments = $arguments[basename((string)$path)] ?? [];
            $locale = str_replace('-', '_', $language);
            foreach ($catalog as $key => $translation) {
                $source = (string)$key;
                if (
                    !is_string($translation) ||
                    $translation === '' ||
                    (!str_contains($source, '{') && !str_contains($translation, '{')) ||
                    in_array($source, $exceptions, true)
                ) {
                    continue;
                }

                ++$messageCount;
                $issues = IcuMessageChecker::check(
                    $source,
                    $translation,
                    $locale,
                    $fileArguments[$source] ?? [],
                );
                $issueCount += count($issues);
                foreach ($issues as $issue) {
                    fprintf(
                        STDOUT,
                        "%s: [%s] %s => %s (%s)\n",
                        $relPath,
                        $issue['type'],
                        $source,
                        $translation,
                        $issue['detail'],
                    );
                }
            }
        }

        fprintf(
            STDERR,
            "Checked %d translations with placeholders, %d issues.\n",
            $messageCount,
            $issueCount,
        );

        return $issueCount;
    }

    /**
     * @return iterable<string>
     */
    private function findPhpFiles(string $root): iterable
    {
        $it = new RecursiveIteratorIterator(
            new RecursiveCallbackFilterIterator(
                new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
                static fn (SplFileInfo $file, string $path, RecursiveDirectoryIterator $it): bool => $it->hasChildren()
                    ? !($it->getSubPath() === '' && in_array($file->getFilename(), self::EXCLUDE_DIRS, true))
                    : $file->getExtension() === 'php',
            ),
        );

        foreach ($it as $file) {
            yield TypeHelper::instanceOf($file, SplFileInfo::class)->getPathname();
        }
    }

    /**
     * @param string[] $categories
     * @return array<string, array<array-key, string>|null>
     */
    private function loadCatalogs(array $categories): array
    {
        $catalogs = [];
        foreach ($categories as $category) {
            $path = $this->getCatalogPath($category);
            if ($path === null) {
                continue; // not managed by our PHP catalogs (e.g., "yii", "db*")
            }

            $catalog = file_exists($path) ? require $path : null;
            // A message that is not a string is treated as missing
            $catalogs[$category] = is_array($catalog) ? array_filter($catalog, is_string(...)) : null;
        }
        return $catalogs;
    }

    private function getCatalogPath(string $category): ?string
    {
        try {
            $source = Yii::$app->i18n->getMessageSource($category);
        } catch (InvalidConfigException) {
            return null;
        }

        // Only our own catalogs (e.g., "yii" is translated by the framework)
        $basePath = (string)Yii::getAlias($source instanceof PhpMessageSource ? $source->basePath : '');
        if ($basePath !== (string)Yii::getAlias('@app/messages')) {
            return null;
        }

        $fileMap = $source instanceof PhpMessageSource ? $source->fileMap : [];
        $file = TypeHelper::stringOrNull($fileMap[$category] ?? null) ?? str_replace('\\', '/', $category) . '.php';
        return $basePath . '/' . self::MASTER_LANGUAGE . '/' . $file;
    }
}
