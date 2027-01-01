<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\db;

use DateMalformedStringException;
use DateTimeImmutable;
use ValueError;

use function preg_match;
use function trim;

/**
 * The bounds of a range of timestamps of PostgreSQL (tstzrange), such as ["2017-08-04 15:00:00+09","2017-08-05 15:00:00+09")
 *
 * Whether a bound is inclusive or exclusive is not kept.
 */
final readonly class TimestampRange
{
    public function __construct(
        public DateTimeImmutable $lower,
        public DateTimeImmutable $upper,
    ) {
    }

    /**
     * @throws ValueError when the value is not a range with both bounds
     * @throws DateMalformedStringException when a bound is not a timestamp
     */
    public static function fromPgsql(string $value): self
    {
        if (preg_match('/^[\[(](.*?)\s*,\s*(.*?)[)\]]$/', trim($value), $match) !== 1) {
            throw new ValueError("The value is not a range: {$value}");
        }

        return new self(self::parseBound($match[1], $value), self::parseBound($match[2], $value));
    }

    /**
     * @throws ValueError when the bound is empty (unbounded)
     * @throws DateMalformedStringException
     */
    private static function parseBound(string $bound, string $value): DateTimeImmutable
    {
        $bound = trim($bound, ' "\'');
        return $bound !== ''
            ? new DateTimeImmutable($bound)
            : throw new ValueError("The range is unbounded: {$value}");
    }
}
