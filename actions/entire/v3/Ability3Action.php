<?php

/**
 * @copyright Copyright (C) 2024-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\v3;

use Yii;
use app\components\helpers\Season3Helper;
use app\components\helpers\SendouInk;
use app\components\helpers\TypeHelper;
use app\components\helpers\TypicalGearConfiguration3;
use app\models\Ability3;
use app\models\Rule3;
use app\models\Season3;
use app\models\StatAbility3XUsage;
use app\models\StatWeapon3XUsageRange;
use app\models\Weapon3;
use yii\base\Action;
use yii\db\Connection;
use yii\db\Expression;
use yii\db\Query;
use yii\db\Transaction;
use yii\helpers\ArrayHelper;
use yii\helpers\Url;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\ServerErrorHttpException;

use function array_map;
use function array_pop;
use function vsprintf;

use const SORT_ASC;

/**
 * @phpstan-import-type TypicalGearCandidate3 from TypicalGearConfiguration3
 * @phpstan-import-type TypicalGearConfig3 from TypicalGearConfiguration3
 */
final class Ability3Action extends Action
{
    private const string PARAM_SEASON_ID = Season3Helper::DEFAULT_SEASON_PARAM_NAME;

    public function run(
        ?string $rule = null,
        ?string $xp = null,
    ): Response|string {
        $controller = TypeHelper::instanceOf($this->controller, Controller::class);

        $params = Yii::$app->db->transaction(
            fn (Connection $db): Response|array => $this->doRun(
                $controller,
                $db,
                $rule,
                $xp,
            ),
            Transaction::REPEATABLE_READ,
        );

        return $params instanceof Response
            ? $params
            : $controller->render('v3/ability3', $params);
    }

    /**
     * @return Response|array<string, mixed>
     */
    private function doRun(
        Controller $controller,
        Connection $db,
        ?string $ruleKey,
        ?string $xpFilter,
    ): Response|array {
        $season = Season3Helper::getUrlTargetSeason(self::PARAM_SEASON_ID);
        $rule = $this->getRule($db, $ruleKey);
        if ($season === null || $rule === null) {
            $season = $season
                ?? Season3Helper::getCurrentSeason()
                ?? throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));

            return $controller->redirect(['entire/ability3',
                'rule' => $rule->key ?? 'area',
                'xp' => $xpFilter,
                self::PARAM_SEASON_ID => $season->id,
            ]);
        }

        if (($xRange = $this->getXPowerRange($db, $season, $xpFilter)) === null) {
            $ranges = $this->getXPowerRanges($db, $season);
            $range = array_pop($ranges) ?? throw new ServerErrorHttpException('No X Power range found');
            return $controller->redirect(['entire/ability3',
                'rule' => $rule->key,
                'xp' => $range->id,
                self::PARAM_SEASON_ID => $season->id,
            ]);
        }

        $abilities = $this->getAbilities($db);
        $data = $this->getData($db, $season, $rule, $xRange);
        $weapons = $this->getWeapons($db, $season);

        return [
            'abilities' => $abilities,
            'typicalGears' => $this->addSetupAnalyzerUrls(
                $this->getTypicalGearCandidates($abilities, $data),
                $weapons,
                $abilities,
            ),
            'data' => $data,
            'rule' => $rule,
            'rules' => $this->getRules($db),
            'season' => $season,
            'seasons' => Season3Helper::getSeasons(),
            'weapons' => $weapons,
            'xRange' => $xRange,
            'xRanges' => $this->getXPowerRanges($db, $season),

            'seasonUrl' => static fn (Season3 $season): string => Url::to(
                ['entire/ability3',
                    'rule' => $rule->key,
                    'xp' => $xRange->id,
                    self::PARAM_SEASON_ID => $season->id,
                ],
            ),

            'ruleUrl' => static fn (Rule3 $rule): string => Url::to(
                ['entire/ability3',
                    'rule' => $rule->key,
                    'xp' => $xRange->id,
                    self::PARAM_SEASON_ID => $season->id,
                ],
            ),

            'xRangeUrl' => static fn (StatWeapon3XUsageRange $range): string => Url::to(
                ['entire/ability3',
                    'rule' => $rule->key,
                    'xp' => $range->id,
                    self::PARAM_SEASON_ID => $season->id,
                ],
            ),
        ];
    }

    private function getRule(Connection $db, ?string $key): ?Rule3
    {
        if (TypeHelper::isBlank($key)) {
            return null;
        }

        return Rule3::find()
            ->andWhere(['not', ['key' => ['nawabari', 'tricolor']]])
            ->andWhere(['key' => $key])
            ->limit(1)
            ->one($db);
    }

    /**
     * @return array<int, StatAbility3XUsage>
     */
    private function getData(
        Connection $db,
        Season3 $season,
        Rule3 $rule,
        StatWeapon3XUsageRange $xRange,
    ): array {
        return ArrayHelper::index(
            StatAbility3XUsage::find()
                ->andWhere([
                    'season_id' => $season->id,
                    'rule_id' => $rule->id,
                    'range_id' => $xRange->id,
                ])
                ->cache(600)
                ->all($db),
            'weapon_id',
        );
    }

    /**
     * @param Ability3[] $abilities
     * @param array<int, StatAbility3XUsage> $data
     * @return array<int, list<TypicalGearCandidate3>>
     */
    private function getTypicalGearCandidates(array $abilities, array $data): array
    {
        $gearTypes = [];
        foreach ($abilities as $ability) {
            $gearTypes[$ability->key] = $ability->gearType?->key;
        }

        $inputs = [];
        foreach ($data as $weaponId => $row) {
            $averages = [];
            foreach ($abilities as $ability) {
                $averages[$ability->key] = TypeHelper::floatOrNull(
                    $row->getAttribute("{$ability->key}_avg"),
                ) ?? 0.0;
            }

            $inputs[$weaponId] = $averages;
        }

        // The calculation is a bit heavy, so cache the results keyed by the inputs themselves
        return Yii::$app->cache->getOrSet(
            [__METHOD__, TypicalGearConfiguration3::VERSION, $gearTypes, $inputs],
            static fn (): array => array_map(
                static fn (array $averages): array => TypicalGearConfiguration3::build($gearTypes, $averages),
                $inputs,
            ),
            86400,
        );
    }

    /**
     * @param array<int, list<TypicalGearCandidate3>> $candidates
     * @param Weapon3[] $weapons
     * @param Ability3[] $abilities
     * @return array<int, list<array{error: float, config: TypicalGearConfig3, sendouInkUrl: string|null}>>
     */
    private function addSetupAnalyzerUrls(array $candidates, array $weapons, array $abilities): array
    {
        $codes = [];
        foreach ($abilities as $ability) {
            $codes[$ability->key] = $ability->sendouink;
        }

        $weaponsById = [];
        foreach ($weapons as $weapon) {
            $weaponsById[$weapon->id] = $weapon;
        }

        $results = [];
        foreach ($candidates as $weaponId => $list) {
            $weapon = $weaponsById[$weaponId] ?? null;
            $results[$weaponId] = array_map(
                static fn (array $candidate): array => [
                    'error' => $candidate['error'],
                    'config' => $candidate['config'],
                    'sendouInkUrl' => SendouInk::getBuildUrl3FromConfig($weapon, $candidate['config'], $codes),
                ],
                $list,
            );
        }

        return $results;
    }

    /**
     * @return array<int, Rule3>
     */
    private function getRules(Connection $db): array
    {
        return ArrayHelper::index(
            Rule3::find()
                ->andWhere(['not', ['key' => ['nawabari', 'tricolor']]])
                ->orderBy(['rank' => SORT_ASC])
                ->all($db),
            'id',
        );
    }

    private function getXPowerRange(
        Connection $db,
        Season3 $season,
        ?string $xpFilter,
    ): ?StatWeapon3XUsageRange {
        $xpFilter = TypeHelper::intOrNull($xpFilter);
        if (($xpFilter ?? 0) === 0) {
            return null;
        }

        return StatWeapon3XUsageRange::find()
            ->andWhere(['{{%stat_weapon3_x_usage_range}}.[[id]]' => $xpFilter])
            ->innerJoinWith(['term'], false)
            ->andWhere([
                '@>',
                '{{%stat_weapon3_x_usage_term}}.[[term]]',
                new Expression(
                    vsprintf('%s::TIMESTAMP(0) WITH TIME ZONE', [
                        $db->quoteValue($season->start_at),
                    ]),
                ),
            ])
            ->limit(1)
            ->cache(86400)
            ->one($db);
    }

    /**
     * @return StatWeapon3XUsageRange[]
     */
    private function getXPowerRanges(
        Connection $db,
        Season3 $season,
    ): array {
        return StatWeapon3XUsageRange::find()
            ->innerJoinWith(['term'], false)
            ->andWhere([
                '@>',
                '{{%stat_weapon3_x_usage_term}}.[[term]]',
                new Expression(
                    vsprintf('%s::TIMESTAMP(0) WITH TIME ZONE', [
                        $db->quoteValue($season->start_at),
                    ]),
                ),
            ])
            ->orderBy([
                '{{%stat_weapon3_x_usage_range}}.[[x_power_range]]' => SORT_ASC,
            ])
            ->cache(86400)
            ->all($db);
    }

    /**
     * @return Weapon3[]
     */
    private function getWeapons(Connection $db, Season3 $season): array
    {
        return Weapon3::find()
            ->with([
                'mainweapon',
                'special',
                'subweapon',
                'weapon3Aliases',
            ])
            ->innerJoinWith(
                [
                    'weapon3Aliases' => static function (Query $query): void {
                        $query->andWhere(['~', '{{%weapon3_alias}}.[[key]]', '^[0-9]+$']);
                    },
                ],
                false,
            )
            ->andWhere(['and',
                ['<', '{{%weapon3}}.[[release_at]]', $season->end_at],
            ])
            ->orderBy([
                '({{%weapon3_alias}}.[[key]]::integer)' => SORT_ASC,
                '{{%weapon3}}.[[id]]' => SORT_ASC,
            ])
            ->cache(86400)
            ->all($db);
    }

    /**
     * @return Ability3[]
     */
    private function getAbilities(Connection $db): array
    {
        return Ability3::find()
            ->with(['gearType'])
            ->orderBy(['rank' => SORT_ASC])
            ->cache(86400)
            ->all($db);
    }
}
