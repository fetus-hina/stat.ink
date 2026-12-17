<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\InjectTo;
use app\components\helpers\TypeHelper;
use app\models\Rule2;
use app\models\SplatoonVersionGroup2;
use app\models\StatWeapon2Tier;
use app\models\query\StatWeapon2TierQuery;
use yii\db\Query;

use function array_map;
use function max;
use function min;
use function sqrt;
use function strcmp;
use function substr;
use function usort;
use function version_compare;
use function vsprintf;

/**
 * Implements what gii does not generate for StatWeapon2Tier
 */
#[InjectTo([StatWeapon2Tier::class])]
trait StatWeapon2TierTrait
{
    public const int PLAYERS_COUNT_THRESHOLD = 50;

    #[Override]
    public static function find(): StatWeapon2TierQuery
    {
        return new StatWeapon2TierQuery(static::class);
    }

    /**
     * Returns the lower bound, the win rate and the upper bound, or the win rate alone with no error
     *
     * @return array{float|int, float|int, float|int}|array{null, float|int, null}|null
     */
    public function getWinRates(): ?array
    {
        if ($this->players_count < 1) {
            return null;
        }
        $rate = (int)$this->win_count / (int)$this->players_count;
        $errorPctPt = $this->getErrorPoint();
        if ($errorPctPt === null) {
            return [null, $rate, null];
        }

        return [
            max(0, $rate - $errorPctPt / 100),
            $rate,
            min(1, $rate + $errorPctPt / 100),
        ];
    }

    public function getErrorPoint(): ?float
    {
        $stdError = $this->calcError();
        return $stdError === null
            ? null
            : $stdError * 100 * 2;
    }

    public function calcError(): ?float
    {
        $battles = (int)$this->players_count;
        $wins = (int)$this->win_count;

        if ($battles < 1 || $wins < 0) {
            return null;
        }

        // ref. http://lfics81.techblog.jp/archives/2982884.html
        $winRate = $wins / $battles;
        $s = sqrt($battles / ($battles - 1.5) * $winRate * (1.0 - $winRate));
        return $s / sqrt($battles);
    }

    /**
     * @return array<string, array{month: string, vTag: string, vName: string}>
     */
    public static function getDateVersionPatterns(Rule2 $rule): array
    {
        $list = array_map(
            // The tag and the name of a version group are nullable; show them as empty, as before
            static fn (array $row): array => [
                'vtag' => TypeHelper::stringOrNull($row['vtag']) ?? '',
                'vname' => TypeHelper::stringOrNull($row['vname']) ?? '',
                'month' => TypeHelper::string($row['month']),
            ],
            new Query()
                ->select([
                    'vtag' => 'MAX({{v}}.[[tag]])',
                    'vname' => 'MAX({{v}}.[[name]])',
                    'month' => '{{t}}.[[month]]',
                ])
                ->from(['t' => static::tableName()])
                ->innerJoin(
                    ['v' => SplatoonVersionGroup2::tableName()],
                    '{{t}}.[[version_group_id]] = {{v}}.[[id]]',
                )
                ->andWhere(['{{t}}.[[rule_id]]' => $rule->id])
                ->groupBy([
                    't.version_group_id',
                    't.month',
                ])
                ->andHaving(['>=', 'MAX({{t}}.[[players_count]])', static::PLAYERS_COUNT_THRESHOLD])
                ->all(),
        );
        usort($list, static fn (array $a, array $b): int => version_compare($b['vtag'], $a['vtag'])
                ?: strcmp($b['month'], $a['month']));
        $results = [];
        foreach ($list as $row) {
            $month = substr($row['month'], 0, 7);
            $results[vsprintf('v%s@%s', [$row['vtag'], $month])] = [
                'month' => $month,
                'vTag' => $row['vtag'],
                'vName' => $row['vname'],
            ];
        }

        return $results;
    }
}
