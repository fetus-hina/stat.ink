<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\validators;

use Override;
use yii\validators\FilterValidator;

use function idn_to_ascii;
use function is_string;
use function preg_replace_callback;
use function str_contains;
use function strtolower;

/**
 * Converts the host of a URL (or of a URL without the scheme) to Punycode
 *
 * The other values, empty strings included, are kept as they are: FilterValidator does not skip
 * the empty values, and the edit forms leave the URL empty when the user clears it.
 */
final class IdnToPunycodeFilterValidator extends FilterValidator
{
    #[Override]
    public function init(): void
    {
        $this->filter = static function (mixed $value): mixed {
            if (!is_string($value) || $value === '') {
                return $value;
            }

            if (!str_contains($value, '/')) {
                return self::toAscii($value);
            }

            // The host follows "//", or starts the value when the scheme is omitted
            return preg_replace_callback(
                str_contains($value, '//') ? '!(?<=//)([^/:]+)!' : '!^([^/:]+)!',
                static fn (array $match): string => self::toAscii($match[1]),
                $value,
                1,
            ) ?? $value;
        };
        parent::init();
    }

    private static function toAscii(string $host): string
    {
        $ascii = idn_to_ascii($host);
        return strtolower($ascii === false ? $host : $ascii);
    }
}
