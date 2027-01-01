<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats\seasonXPower;

use TypeError;
use app\components\helpers\TypeHelper;

/**
 * The X Power of a user in the X Battles of a rule on a day
 */
final readonly class DailyXPower
{
    /**
     * @param string $date The date in UTC, as YYYY-MM-DD
     * @param int $count The battles
     * @param float $final The X Power after the last battle of the day
     */
    public function __construct(
        public int $ruleId,
        public string $date,
        public int $count,
        public float $min,
        public float $max,
        public float $avg,
        public float $final,
    ) {
    }

    /**
     * Reads a row of the query
     *
     * @param array<mixed> $row A row of the query
     * @throws TypeError
     */
    public static function fromRow(array $row): self
    {
        return new self(
            ruleId: TypeHelper::int($row['rule_id'] ?? null),
            date: TypeHelper::string($row['date'] ?? null),
            count: TypeHelper::int($row['count'] ?? null),
            min: TypeHelper::float($row['min'] ?? null),
            max: TypeHelper::float($row['max'] ?? null),
            avg: TypeHelper::float($row['avg'] ?? null),
            final: TypeHelper::float($row['final'] ?? null),
        );
    }

    /**
     * @param list<self> $list
     * @return array<string, array<int, self>> `[date => [ruleId => data]]`
     */
    public static function indexByDateAndRule(array $list): array
    {
        $ret = [];
        foreach ($list as $data) {
            $ret[$data->date][$data->ruleId] = $data;
        }

        return $ret;
    }
}
