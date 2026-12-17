<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use UnexpectedValueException;
use app\attributes\InjectTo;
use app\models\Language;
use app\models\query\LanguageQuery;

use function preg_match;
use function strtolower;
use function vsprintf;

/**
 * Implements what gii does not generate for Language
 *
 * @property-read string[] $htmlClasses
 * @property-read string $countryCode
 * @property-read string $languageCode
 * @property-read string $languageId
 */
#[InjectTo([Language::class])]
trait LanguageTrait
{
    #[Override]
    public static function find(): LanguageQuery
    {
        return new LanguageQuery(static::class);
    }

    public function getLanguageId(): string
    {
        return vsprintf('%s-%s', $this->splitLangId());
    }

    public function getLanguageCode(): string
    {
        return $this->splitLangId()[0];
    }

    public function getCountryCode(): string
    {
        return strtolower($this->splitLangId()[1]);
    }

    /**
     * @return array{string, string}
     */
    private function splitLangId(): array
    {
        if (preg_match('/^(\w+)[-_](\w+)/', $this->lang, $match) !== 1) {
            throw new UnexpectedValueException('Invalid language format: ' . $this->lang);
        }

        return [
            $match[1],
            $match[2],
        ];
    }

    /**
     * @return string[]
     */
    public function getHtmlClasses(): array
    {
        return [
            'lang-' . strtolower($this->getLanguageCode()), // lang-ja
            'lang-' . strtolower($this->getLanguageId()), // lang-ja-jp
        ];
    }
}
