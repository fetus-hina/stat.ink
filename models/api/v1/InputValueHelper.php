<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v1;

use app\components\helpers\TypeHelper;

use function array_filter;
use function array_map;
use function is_array;
use function is_string;
use function max;
use function min;
use function sprintf;
use function vsprintf;

use const ARRAY_FILTER_USE_KEY;

/**
 * Converts the validated input values of the v1 API forms
 *
 * The conversions keep the behavior of the casts that were used before, e.g. (int)"0120" is 120.
 */
final class InputValueHelper
{
    private function __construct()
    {
    }

    /**
     * Returns the values of an input map that setAttributes() can take
     *
     * Integer keys are dropped, as setAttributes() ignores them anyway.
     *
     * @return array<string, mixed>
     */
    public static function attributesOf(mixed $value): array
    {
        return is_array($value) ? array_filter($value, is_string(...), ARRAY_FILTER_USE_KEY) : [];
    }

    /**
     * Converts a validated integer input; null for an empty value
     */
    public static function optionalInt(mixed $value): ?int
    {
        $value = TypeHelper::stringOrEmpty($value);
        return $value === '' ? null : (int)$value;
    }

    /**
     * Converts a validated string input; null for an empty value
     */
    public static function optionalString(mixed $value): ?string
    {
        $value = TypeHelper::stringOrEmpty($value);
        return $value === '' ? null : $value;
    }

    /**
     * Converts a validated percentage to one decimal place; null for an empty value
     *
     * @return numeric-string|null
     */
    public static function optionalPercent(mixed $value): ?string
    {
        $value = TypeHelper::stringOrEmpty($value);
        return $value === '' ? null : sprintf('%.1f', (float)$value);
    }

    /**
     * Returns the hue of a validated team color (attributes of TeamColorForm)
     */
    public static function teamColorHue(mixed $color): ?int
    {
        return self::optionalInt(is_array($color) ? ($color['hue'] ?? null) : null);
    }

    /**
     * Returns the RGB of a validated team color (attributes of TeamColorForm) as "rrggbb"
     */
    public static function teamColorRgb(mixed $color): ?string
    {
        $rgb = is_array($color) ? ($color['rgb'] ?? null) : null;
        return is_array($rgb)
            ? vsprintf('%02x%02x%02x', array_map(TypeHelper::stringOrNull(...), $rgb))
            : null;
    }

    /**
     * Converts a validated color component, keeping it in 0-255
     *
     * @return int<0, 255>
     */
    public static function colorComponent(mixed $value): int
    {
        return max(0, min(255, (int)TypeHelper::stringOrEmpty($value)));
    }
}
