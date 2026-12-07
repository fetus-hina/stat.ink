<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use DateTimeImmutable;
use DateTimeZone;
use NoDiscard;
use RuntimeException;
use TypeError;
use Yii;
use app\models\Language;
use yii\helpers\Html;
use yii\helpers\Url;

use function array_intersect_key;
use function array_keys;
use function array_merge;
use function implode;
use function setlocale;
use function sprintf;
use function str_replace;
use function strnatcasecmp;
use function uksort;

use const LC_COLLATE;

final class I18n
{
    public static function languageLinkTags(): string
    {
        $controller = Yii::$app->controller;
        $request = Yii::$app->request;
        if ($controller === null || !$request->isGet) {
            return '';
        }
        $params = $request->get();
        unset($params['_lang_']);

        if (($route = $controller->route) === '') {
            return '';
        }

        $ret = [];
        foreach (Language::find()->standard()->all() as $lang) {
            $newParams = array_merge(
                [$route, '_lang_' => $lang->lang],
                $params,
            );
            $ret[] = Html::tag(
                'link',
                '',
                [
                    'rel' => 'alternate',
                    'hreflang' => $lang->languageId,
                    'href' => Url::to($newParams, true),
                ],
            );
        }
        return implode("\n", $ret) . "\n";
    }

    /**
     * Loads a message file, which returns the translations by the source messages
     *
     * A source message that looks like an integer (such as "1") is an int key, as PHP converts it.
     *
     * @return array<array-key, string>
     * @throws TypeError if the file does not return an array of strings
     */
    public static function loadTranslateTable(string $filePath): array
    {
        $table = [];
        foreach (TypeHelper::array(include $filePath) as $key => $value) {
            $table[$key] = TypeHelper::string($value);
        }

        return $table;
    }

    /**
     * Brings the keys of a translated catalog in line with the source catalog (Japanese): adds the missing keys
     * with an empty translation and removes the keys that the source no longer has
     *
     * @param array<array-key, string> $source
     * @param array<array-key, string> $current
     * @return array{array<array-key, string>, bool} the synchronized catalog, and whether it differs from $current
     */
    public static function syncTranslateTable(array $source, array $current): array
    {
        $table = array_intersect_key($current, $source);
        foreach (array_keys($source) as $key) {
            $table[$key] ??= '';
        }

        return [$table, $table !== $current];
    }

    /**
     * @param array<array-key, string> $data
     */
    public static function createTranslateTableCode(string $filePath, array $data): string
    {
        $localeHandler = self::switchSystemLocale(LC_COLLATE, 'C');
        uksort($data, static fn (int|string $a, int|string $b): int => strnatcasecmp((string)$a, (string)$b));
        unset($localeHandler);

        // The author lives in Japan!
        $now = new DateTimeImmutable(
            sprintf('@%d', DateTimeHelper::requestTime()),
            new DateTimeZone('Asia/Tokyo'),
        );
        $php = [
            '<?php',
            '',
            '/**',
            ' * @copyright Copyright (C) 2015-' . $now->format('Y') . ' AIZAWA Hina',
            ' * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT',
        ];
        $php[] = ' */';
        $php[] = '';
        $php[] = 'declare(strict_types=1);';
        $php[] = '';
        $php[] = 'return [';
        foreach ($data as $englishName => $localName) {
            $php[] = sprintf(
                "    '%s' => '%s',",
                self::addslashes((string)$englishName),
                self::addslashes($localName),
            );
        }
        $php[] = '];';

        return implode("\n", $php) . "\n";
    }

    /**
     * @return Resource<array{int, string}>
     */
    #[NoDiscard('the returned Resource undoes its work when it is dropped')]
    private static function switchSystemLocale(int $category, string $locale): Resource
    {
        $oldLocale = setlocale($category, '0'); // get current locale
        if ($oldLocale === false) {
            throw new RuntimeException('Could not get the current locale');
        }

        setlocale($category, $locale);
        return new Resource(
            [$category, $oldLocale],
            static function (array $oldData): void {
                setlocale(...$oldData);
            },
        );
    }

    private static function addslashes(string $string): string
    {
        return str_replace(
            ['\\', "'"],
            ['\\\\', "\\'"],
            $string,
        );
    }
}
