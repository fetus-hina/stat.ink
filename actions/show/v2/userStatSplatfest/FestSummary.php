<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v2\userStatSplatfest;

use TypeError;
use app\components\helpers\TypeHelper;

use function is_bool;

/**
 * The turf war battles of a user in a Splatfest of Splatoon 2
 *
 * The Splatfest powers keep the representation that the database returns, as the view formats them.
 */
final readonly class FestSummary
{
    /**
     * @param int $kd_present The battles that have both the kills and the deaths
     * @param int $inked_present The battles that have the turf inked
     * @param bool $is_v4 Whether the Splatfest was held after version 4.0.0
     * @param int|float|numeric-string|null $fest_power_v1
     * @param int|float|numeric-string|null $fest_power_v4_normal
     * @param int|float|numeric-string|null $fest_power_v4_pro
     */
    public function __construct(
        public int $fest_id,
        public int $count,
        public int $win,
        public int $lose,
        public int $kd_present,
        public ValueStats $kill,
        public ValueStats $death,
        public int $inked_present,
        public ValueStats $inked,
        public bool $is_v4,
        public ?int $clout_normal,
        public ?int $clout_pro,
        public int|float|string|null $fest_power_v1,
        public int|float|string|null $fest_power_v4_normal,
        public int|float|string|null $fest_power_v4_pro,
    ) {
    }

    /**
     * @param array<mixed> $row
     * @throws TypeError
     */
    public static function fromRow(array $row): self
    {
        return new self(
            fest_id: TypeHelper::int($row['fest_id']),
            count: TypeHelper::int($row['count']),
            win: TypeHelper::int($row['win']),
            lose: TypeHelper::int($row['lose']),
            kd_present: TypeHelper::int($row['kd_present']),
            kill: ValueStats::fromRow($row, 'kill'),
            death: ValueStats::fromRow($row, 'death'),
            inked_present: TypeHelper::int($row['inked_present']),
            inked: ValueStats::fromRow($row, 'inked'),
            is_v4: is_bool($row['is_v4']) ? $row['is_v4'] : throw new TypeError('is_v4 is not a boolean'),
            clout_normal: self::intOrNull($row['clout_normal']),
            clout_pro: self::intOrNull($row['clout_pro']),
            fest_power_v1: TypeHelper::numericOrNull($row['fest_power_v1']),
            fest_power_v4_normal: TypeHelper::numericOrNull($row['fest_power_v4_normal']),
            fest_power_v4_pro: TypeHelper::numericOrNull($row['fest_power_v4_pro']),
        );
    }

    /**
     * Unlike TypeHelper::intOrNull(), throws TypeError for a value that is not null and not an integer
     *
     * @throws TypeError
     */
    private static function intOrNull(mixed $value): ?int
    {
        return $value === null ? null : TypeHelper::int($value);
    }
}
