<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats\dailyReport;

use LogicException;
use TypeError;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\Lobby3;
use app\models\Map3;
use app\models\Rule3;
use app\models\Weapon3;

use function array_keys;
use function array_values;
use function implode;
use function krsort;
use function strnatcasecmp;
use function usort;

use const SORT_STRING;

/**
 * The battles of a day, in total and by lobby, rule, stage and weapon
 */
final readonly class Day
{
    /**
     * @param string $date The date in the time zone of the user, as YYYY-MM-DD
     * @param list<Row> $rows
     */
    public function __construct(
        public string $date,
        public Summary $summary,
        public array $rows,
    ) {
    }

    /**
     * Builds the days of the report from the rows of the query, newest first
     *
     * The rows are the daily totals (see isDailyTotal()) and the details by lobby, rule, stage and weapon.
     * The rows of a day are sorted by the lobby, the rule, the stage and the weapon.
     *
     * @param list<array<mixed>> $rows
     * @param array<int, Lobby3> $lobbies
     * @param array<int, Rule3> $rules
     * @param array<int, Map3> $maps
     * @param array<int, Weapon3> $weapons
     * @param list<string> $columns The columns of battle3 summarized in the rows
     * @return list<self>
     * @throws LogicException when a date has details but no daily total
     * @throws TypeError when a row refers to a model that is not given
     */
    public static function buildList(
        array $rows,
        array $lobbies,
        array $rules,
        array $maps,
        array $weapons,
        array $columns,
    ): array {
        /** @var array<string, Summary> $summaries */
        $summaries = [];
        /** @var array<string, list<Row>> $rowsByDate */
        $rowsByDate = [];
        foreach ($rows as $row) {
            $date = TypeHelper::string($row['date'] ?? null);
            if (self::isDailyTotal($row)) {
                $summaries[$date] = Summary::fromRow($row, $columns);
                continue;
            }

            $rowsByDate[$date][] = new Row(
                lobby: TypeHelper::instanceOf($lobbies[TypeHelper::int($row['lobby_id'] ?? null)] ?? null, Lobby3::class),
                rule: TypeHelper::instanceOf($rules[TypeHelper::int($row['rule_id'] ?? null)] ?? null, Rule3::class),
                map: TypeHelper::instanceOf($maps[TypeHelper::int($row['map_id'] ?? null)] ?? null, Map3::class),
                weapon: TypeHelper::instanceOf($weapons[TypeHelper::int($row['weapon_id'] ?? null)] ?? null, Weapon3::class),
                summary: Summary::fromRow($row, $columns),
            );
        }

        /** @var array<string, self> $days */
        $days = [];
        foreach ($summaries as $date => $summary) {
            $date = (string)$date;
            $days[$date] = new self($date, $summary, self::sortRows($rowsByDate[$date] ?? []));
            unset($rowsByDate[$date]);
        }

        if ($rowsByDate !== []) {
            throw new LogicException('Daily total is missing for ' . implode(', ', array_keys($rowsByDate)));
        }

        krsort($days, SORT_STRING);

        return array_values($days);
    }

    /**
     * Returns whether a row of the query is the total of a day (GROUPING(...) = 1), not a detail
     *
     * @param array<mixed> $row
     */
    public static function isDailyTotal(array $row): bool
    {
        return TypeHelper::int($row['is_daily'] ?? null) === 1;
    }

    /**
     * @param list<Row> $rows
     * @return list<Row>
     */
    private static function sortRows(array $rows): array
    {
        usort(
            $rows,
            static fn (Row $a, Row $b): int => $a->lobby->rank <=> $b->lobby->rank
                ?: $a->rule->rank <=> $b->rule->rank
                ?: strnatcasecmp(Yii::t('app-map3', $a->map->name), Yii::t('app-map3', $b->map->name))
                ?: strnatcasecmp(
                    Yii::t('app-weapon3', $a->weapon->name),
                    Yii::t('app-weapon3', $b->weapon->name),
                ),
        );

        return $rows;
    }
}
