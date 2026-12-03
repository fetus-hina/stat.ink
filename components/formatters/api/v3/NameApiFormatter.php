<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use Yii;
use app\models\Language;

use function array_map;
use function str_replace;

use const SORT_ASC;

final class NameApiFormatter
{
    /**
     * @return array<string, string>|null
     */
    public static function toJson(?string $usName, string $msgCategory, bool $fullTranslate = false): ?array
    {
        return $usName === null
            ? null
            : self::translateToAll($usName, $msgCategory, self::getTargetLanguages($fullTranslate));
    }

    /**
     * @param string[] $languages
     * @phpstan-return array<string, string>
     */
    private static function translateToAll(string $usName, string $msgCategory, array $languages): array
    {
        $i18n = Yii::$app->i18n;
        $results = [];
        foreach ($languages as $lang) {
            $results[str_replace('-', '_', $lang)] = $i18n->translate($msgCategory, $usName, [], $lang);
        }

        return $results;
    }

    /**
     * @return string[]
     */
    private static function getTargetLanguages(bool $fullTranslate): array
    {
        return $fullTranslate
            ? self::getAvailableLanguageCodes()
            : ['en-US', 'ja-JP'];
    }

    /**
     * @return string[]
     */
    private static function getAvailableLanguageCodes(): array
    {
        /** @var string[]|null $cache */
        static $cache = null;
        if ($cache === null) {
            $cache = array_map(
                static fn (Language $model): string => $model->lang,
                Language::find()
                    ->standard()
                    ->orderBy(['lang' => SORT_ASC])
                    ->all(),
            );
        }

        return $cache;
    }
}
