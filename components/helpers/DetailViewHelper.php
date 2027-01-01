<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use Closure;
use LogicException;
use yii\helpers\Html;
use yii\i18n\Formatter;

use function is_array;
use function is_string;
use function strtr;

/**
 * Renders the attributes of yii\widgets\DetailView in a custom template callback
 */
final class DetailViewHelper
{
    public const string ROW_TEMPLATE = '<tr><th{captionOptions}>{label}</th><td{contentOptions}>{value}</td></tr>';

    /**
     * Formats the value of a normalized attribute with its format
     *
     * @param array<mixed> $attribute
     * @throws LogicException if the format is not one that Formatter::format() takes
     */
    public static function formatValue(array $attribute, Formatter $formatter): string
    {
        $format = $attribute['format'] ?? null;
        if (!is_string($format) && !is_array($format) && !$format instanceof Closure) {
            throw new LogicException('Unexpected format');
        }

        return TypeHelper::stringOrEmpty($formatter->format($attribute['value'] ?? null, $format));
    }

    /**
     * Fills the template with the label and the options of the attribute, and the formatted value
     *
     * The template takes {label}, {value}, {captionOptions} and {contentOptions}, like the string
     * template of DetailView.
     *
     * @param array<mixed> $attribute
     */
    public static function renderTemplate(
        array $attribute,
        string $value,
        string $template = self::ROW_TEMPLATE,
    ): string {
        return strtr($template, [
            '{label}' => TypeHelper::string($attribute['label'] ?? null),
            '{value}' => $value,
            '{captionOptions}' => Html::renderTagAttributes(TypeHelper::array($attribute['captionOptions'] ?? [])),
            '{contentOptions}' => Html::renderTagAttributes(TypeHelper::array($attribute['contentOptions'] ?? [])),
        ]);
    }
}
