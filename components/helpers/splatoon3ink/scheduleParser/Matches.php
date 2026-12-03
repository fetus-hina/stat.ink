<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\splatoon3ink\scheduleParser;

use Exception;
use app\components\helpers\TypeHelper;
use app\components\helpers\splatoon3ink\ScheduleParser;
use app\models\Map3;
use app\models\Map3Alias;
use app\models\Rule3;
use app\models\Rule3Alias;
use app\models\api\v3\postBattle\TypeHelperTrait;
use yii\helpers\ArrayHelper;

use function array_map;
use function ceil;
use function filter_var;
use function is_array;
use function is_int;
use function strtolower;
use function strtotime;
use function usort;

use const FILTER_VALIDATE_INT;

/**
 * @phpstan-import-type MatchSchedule from ScheduleParser
 */
trait Matches
{
    use TypeHelperTrait;

    /**
     * @param array<mixed> $nodes
     * @return list<MatchSchedule>
     */
    protected static function regularMatch(array $nodes): array
    {
        return self::process($nodes, 'regularMatchSetting');
    }

    /**
     * @param array<mixed> $nodes
     * @return list<MatchSchedule>
     */
    protected static function bankaraOpen(array $nodes): array
    {
        return self::process($nodes, 'bankaraMatchSettings', 'bankaraMode', 'OPEN');
    }

    /**
     * @param array<mixed> $nodes
     * @return list<MatchSchedule>
     */
    protected static function bankaraChallenge(array $nodes): array
    {
        return self::process($nodes, 'bankaraMatchSettings', 'bankaraMode', 'CHALLENGE');
    }

    /**
     * @param array<mixed> $nodes
     * @return list<MatchSchedule>
     */
    protected static function xMatch(array $nodes): array
    {
        return self::process($nodes, 'xMatchSetting');
    }

    /**
     * @param array<mixed> $nodes
     * @return list<MatchSchedule>
     */
    protected static function leagueMatch(array $nodes): array
    {
        return self::process($nodes, 'leagueMatchSetting');
    }

    /**
     * @param array<mixed> $nodes
     * @return list<MatchSchedule>
     */
    protected static function splatfestOpen(array $nodes): array
    {
        return self::process($nodes, 'festMatchSettings', 'festMode', 'REGULAR');
    }

    /**
     * @param array<mixed> $nodes
     * @return list<MatchSchedule>
     */
    protected static function splatfestChallenge(array $nodes): array
    {
        return self::process($nodes, 'festMatchSettings', 'festMode', 'CHALLENGE');
    }

    /**
     * Without $modeField, $structureKey names a setting object. With it, $structureKey names a list of
     * settings, and the one whose $modeField is $modeValue is used.
     *
     * @param array<mixed> $nodes
     * @return list<MatchSchedule>
     */
    private static function process(
        array $nodes,
        string $structureKey,
        ?string $modeField = null,
        ?string $modeValue = null,
    ): array {
        $results = [];
        foreach ($nodes as $node) {
            if (!is_array($node) || ArrayHelper::getValue($node, $structureKey) === null) {
                continue;
            }

            $setting = TypeHelper::array(ArrayHelper::getValue($node, $structureKey));
            $startTime = TypeHelper::string(ArrayHelper::getValue($node, 'startTime'));
            if ($modeField === null) {
                $results[] = self::processNode($setting, $startTime);
            } else {
                // バンカラマッチとフェスマッチは $structureKey で示される構造がさらに配列になっている
                foreach ($setting as $settingNode) {
                    if (is_array($settingNode) && ArrayHelper::getValue($settingNode, $modeField) === $modeValue) {
                        $results[] = self::processNode($settingNode, $startTime);
                    }
                }
            }
        }

        usort(
            $results,
            static fn (array $a, array $b): int => $a['period'] <=> $b['period'],
        );

        return $results;
    }

    /**
     * @param array<mixed> $dataStructure
     * @return MatchSchedule
     */
    private static function processNode(array $dataStructure, string $startTimeStr): array
    {
        return [
            'period' => self::calcPeriod($startTimeStr),
            'rule_id' => ArrayHelper::getValue($dataStructure, 'vsRule.rule')
                |> TypeHelper::string(...)
                |> strtolower(...)
                |> self::rule(...),
            'map_ids' => array_map(
                static fn (mixed $stage): ?int => ArrayHelper::getValue(TypeHelper::array($stage), 'vsStageId')
                    |> TypeHelper::int(...)
                    |> self::map(...),
                TypeHelper::array(ArrayHelper::getValue($dataStructure, 'vsStages')),
            ),
        ];
    }

    private static function calcPeriod(string $startTimeStr): int
    {
        $timestamp = filter_var(
            @strtotime($startTimeStr),
            FILTER_VALIDATE_INT,
        );
        if (is_int($timestamp)) {
            return (int)ceil($timestamp / 7200);
        }

        throw new Exception("Failed to parse timestamp \"{$startTimeStr}\"");
    }

    private static function rule(string $splatnetKey): ?int
    {
        return self::key2id($splatnetKey, Rule3::class, Rule3Alias::class, 'rule_id');
    }

    private static function map(int $vsStageId): ?int
    {
        return self::key2id((string)$vsStageId, Map3::class, Map3Alias::class, 'map_id');
    }
}
