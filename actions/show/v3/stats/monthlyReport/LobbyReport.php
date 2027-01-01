<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats\monthlyReport;

use Yii;
use app\components\helpers\Battle3WinLoseStats;
use app\models\Lobby3;
use app\models\Rule3;

use function array_map;
use function array_values;
use function strnatcasecmp;
use function usort;

/**
 * The battles of a month in a lobby, by rule
 */
final readonly class LobbyReport
{
    /**
     * @param list<RuleReport> $rules
     */
    public function __construct(
        public Lobby3 $lobby,
        public array $rules,
    ) {
    }

    /**
     * Builds the details of the report by lobby, rule and stage
     *
     * Private battles and battles without the rule are excluded.
     * The total of a rule includes the battles without the stage, so that it matches the battle list.
     * The lobbies are sorted by the group and the lobby, the rules by the rule,
     * and the stages by the win rate (see Battle3WinLoseStats::compareByWinRate()) and the name.
     *
     * @param list<Row> $rows
     * @return list<self>
     */
    public static function buildList(array $rows): array
    {
        /** @var array<int, array{lobby: Lobby3, rules: array<int, array{rule: Rule3, stats: list<Battle3WinLoseStats>, maps: list<MapReport>}>}> $tree */
        $tree = [];
        foreach ($rows as $row) {
            $rule = $row->rule;
            if ($rule === null || $row->lobby->group->key === 'private') {
                continue;
            }

            $lobbyId = (int)$row->lobby->id;
            $ruleId = (int)$rule->id;
            $tree[$lobbyId] ??= ['lobby' => $row->lobby, 'rules' => []];
            $tree[$lobbyId]['rules'][$ruleId] ??= ['rule' => $rule, 'stats' => [], 'maps' => []];
            $tree[$lobbyId]['rules'][$ruleId]['stats'][] = $row->stats;
            if ($row->map !== null) {
                $tree[$lobbyId]['rules'][$ruleId]['maps'][] = new MapReport($row->map, $row->stats);
            }
        }

        $lobbies = array_map(
            static fn (array $lobbyInfo): self => new self(
                lobby: $lobbyInfo['lobby'],
                rules: self::sortRules(
                    array_map(
                        static fn (array $ruleInfo): RuleReport => new RuleReport(
                            rule: $ruleInfo['rule'],
                            stats: Battle3WinLoseStats::sum($ruleInfo['stats']),
                            maps: self::sortMaps($ruleInfo['maps']),
                        ),
                        array_values($lobbyInfo['rules']),
                    ),
                ),
            ),
            array_values($tree),
        );

        usort(
            $lobbies,
            static fn (self $a, self $b): int => $a->lobby->group->rank <=> $b->lobby->group->rank
                ?: $a->lobby->rank <=> $b->lobby->rank,
        );

        return $lobbies;
    }

    /**
     * @param list<RuleReport> $rules
     * @return list<RuleReport>
     */
    private static function sortRules(array $rules): array
    {
        usort($rules, static fn (RuleReport $a, RuleReport $b): int => $a->rule->rank <=> $b->rule->rank);
        return $rules;
    }

    /**
     * @param list<MapReport> $maps
     * @return list<MapReport>
     */
    private static function sortMaps(array $maps): array
    {
        usort(
            $maps,
            static fn (MapReport $a, MapReport $b): int => Battle3WinLoseStats::compareByWinRate($a->stats, $b->stats)
                ?: strnatcasecmp(Yii::t('app-map3', $a->map->name), Yii::t('app-map3', $b->map->name)),
        );

        return $maps;
    }
}
