<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\i18n;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use NumberFormatter;
use RuntimeException;
use Yii;
use app\components\helpers\TypeHelper;
use app\components\widgets\TimestampColumnWidget;
use yii\helpers\Html;

use function http_build_query;
use function implode;
use function is_float;
use function is_int;
use function is_numeric;
use function is_string;
use function pow;
use function preg_last_error_msg;
use function preg_match;
use function preg_replace;
use function round;
use function sprintf;
use function str_starts_with;
use function strtoupper;
use function substr;
use function vsprintf;

final class Formatter extends \yii\i18n\Formatter
{
    public function asHtmlDatetime(mixed $value, ?string $format = null): string
    {
        return $this->asHtmlDatetimeEx($value, $format, $format);
    }

    public function asHtmlDatetimeEx(mixed $value, ?string $formatD = null, ?string $formatT = null): string
    {
        if ($value === null) {
            return $this->asDatetime($value, $formatD);
        }

        $timestamp = $this->toUnixTimestamp($value);
        return Html::tag(
            'time',
            Html::encode(implode(' ', [
                $this->asDate($timestamp, $formatD),
                $this->asTime($timestamp, $formatT),
            ])),
            ['datetime' => DateTimeImmutable::createFromTimestamp($timestamp)->format(DateTimeInterface::ATOM)],
        );
    }

    public function asHtmlRelative(mixed $value): string
    {
        if ($value === null) {
            return $this->asRelativeTime($value);
        }

        $timestamp = $this->toUnixTimestamp($value);
        return Html::tag(
            'time',
            Html::encode($this->asRelativeTime($timestamp)),
            [
                'datetime' => DateTimeImmutable::createFromTimestamp($timestamp)->format(DateTimeInterface::ATOM),
                'title' => $this->asDatetime($timestamp, 'medium'),
                'class' => 'auto-tooltip',
            ],
        );
    }

    public function asTimestampColumn(mixed $value, bool $withReltime = true): string
    {
        return TimestampColumnWidget::widget([
            'value' => $value,
            'showRelative' => $withReltime,
            'formatter' => $this,
        ]);
    }

    /**
     * Converts a date/time value to a UNIX timestamp
     *
     * @throws InvalidArgumentException if the value is not a date/time value
     */
    public function toUnixTimestamp(mixed $value): int
    {
        return match (true) {
            is_int($value) => $value,
            is_float($value) => (int)$value,
            is_string($value), $value instanceof DateTimeInterface => (int)$this->asTimestamp($value),
            default => throw new InvalidArgumentException('The value is not a date/time value'),
        };
    }

    public function asMetricPrefixed(mixed $value, int $decimal = 0): ?string
    {
        if ($value === null) {
            return $this->nullDisplay;
        }

        $prefixes = [
            'Y' => pow(10, 24),
            'Z' => pow(10, 21),
            'E' => pow(10, 18),
            'P' => pow(10, 15),
            'T' => pow(10, 12),
            'G' => pow(10, 9),
            'M' => pow(10, 6),
            'k' => pow(10, 3),
        ];
        // Values that are not numbers are left to asDecimal() below, as before (e.g. '' is shown as 0)
        $number = is_int($value) ? $value : (TypeHelper::floatOrNull($value) ?? 0.0);
        foreach ($prefixes as $prefix => $weight) {
            if ($number >= $weight) {
                return sprintf(
                    '%s%s',
                    $this->asDecimal($number / $weight, $decimal),
                    $prefix,
                );
            }
        }

        return is_int($value)
            ? $this->asInteger($value)
            : $this->asDecimal($value, $decimal);
    }

    /**
     * Formats a "power" value (X Power, Splatfest Power, Anarchy Power, etc.)
     *
     * Thousand separators are never inserted (e.g. "1234.5"), while the decimal sign follows the locale
     * (e.g. "1234,5" in French).
     * The value is truncated, not rounded (e.g. 1234.56 => "1234.5").
     */
    public function asPower(mixed $value, int $decimals = 1): string
    {
        if ($value === null) {
            return $this->nullDisplay ?? '';
        }

        if (is_numeric($value)) {
            // Cast to float to avoid Yii's string fallback path, which ignores the options below,
            // and drop the floating-point error so that 2000.2999999999997 is not truncated to 2000.2
            $value = round((float)$value, $decimals + 6);
        }

        return $this->asDecimal(
            $value,
            $decimals,
            [
                NumberFormatter::GROUPING_USED => 0,
                NumberFormatter::ROUNDING_MODE => NumberFormatter::ROUND_DOWN,
            ],
        );
    }

    /**
     * @param array<mixed> $options
     */
    public function asTranslated(
        mixed $value,
        string $category = 'app',
        array $options = [],
        bool $escape = true,
    ): string {
        if ($value === null) {
            return $this->nullDisplay ?? '';
        }

        $text = Yii::t($category, TypeHelper::stringOrNull($value) ?? '', $options);
        return $escape ? $this->asText($text) : $text;
    }

    public function asReplayCode3(mixed $value, bool $link = true): string
    {
        if (!is_string($value)) {
            return $this->nullDisplay ?? '';
        }

        $value = preg_replace('/[^0-9A-Z]+/', '', strtoupper($value))
            ?? throw new RuntimeException(preg_last_error_msg());
        if (preg_match('/^[0-9A-Z]{16}$/', $value) !== 1) {
            return $this->nullDisplay ?? '';
        }

        $value = implode('-', [
            substr($value, 0, 4),
            substr($value, 4, 4),
            substr($value, 8, 4),
            substr($value, 12, 4),
        ]);

        if (!$link || !str_starts_with($value, 'R')) {
            return $this->asText($value);
        }

        $url = vsprintf('https://s.nintendo.com/av5ja-lp1/znca/game/4834290508791808?%s', [
            http_build_query(
                [
                    'p' => vsprintf('/replay?%s', [
                        http_build_query(['code' => $value]),
                    ]),
                ],
            ),
        ]);

        return Html::a(
            Html::encode($value),
            $url,
            [
                'target' => '_blank',
                'rel' => 'noopener noreferrer',
            ],
        );
    }
}
