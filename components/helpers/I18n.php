<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use TypeError;
use Yii;
use app\models\Language;
use yii\helpers\Html;
use yii\helpers\Url;

use function array_merge;
use function implode;
use function setlocale;
use function sprintf;
use function str_replace;
use function strnatcasecmp;
use function uksort;

use const LC_COLLATE;

class I18n
{
    public static function languageLinkTags(): string
    {
        $controller = Yii::$app->controller;
        $request = Yii::$app->request;
        if (!$controller || !$request || !$request->isGet) {
            return '';
        }
        $params = $request->get();
        unset($params['_lang_']);

        if (!$route = $controller->route) {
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
     * @return array<string, string>
     * @throws TypeError if the file does not return an array of strings
     */
    public static function loadTranslateTable(string $filePath): array
    {
        $table = [];
        foreach (TypeHelper::array(include $filePath) as $key => $value) {
            $table[(string)$key] = TypeHelper::string($value);
        }

        return $table;
    }

    /**
     * @param array<string, string> $data
     */
    public static function createTranslateTableCode(string $filePath, array $data): string
    {
        $localeHandler = self::switchSystemLocale(LC_COLLATE, 'C');
        uksort($data, strnatcasecmp(...));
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
                self::addslashes($englishName),
                self::addslashes($localName),
            );
        }
        $php[] = '];';

        return implode("\n", $php) . "\n";
    }

    /**
     * @return Resource<array{int, string}>
     */
    private static function switchSystemLocale(int $category, string $locale): Resource
    {
        $oldLocale = setlocale($category, '0') // get current locale
            ?: throw new RuntimeException('Could not get the current locale');
        setlocale($category, $locale);
        return new Resource(
            [$category, $oldLocale],
            function (array $oldData): void {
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
