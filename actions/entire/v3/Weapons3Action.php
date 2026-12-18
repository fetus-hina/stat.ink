<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\v3;

use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Yii;
use app\components\helpers\Season3Helper;
use app\components\helpers\TypeHelper;
use app\models\Lobby3;
use app\models\Rule3;
use app\models\Season3;
use app\models\SplatoonVersion3;
use app\models\StatWeapon3Usage;
use app\models\StatWeapon3UsagePerVersion;
use app\models\StatWeapon3XUsage;
use app\models\StatWeapon3XUsagePerVersion;
use app\models\StatWeapon3XUsageRange;
use yii\base\Action;
use yii\db\Connection;
use yii\db\Expression;
use yii\db\Transaction;
use yii\helpers\ArrayHelper;
use yii\helpers\Url;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function version_compare;
use function vsprintf;

use const SORT_ASC;
use const SORT_DESC;

final class Weapons3Action extends Action
{
    private const string PARAM_SEASON_ID = Season3Helper::DEFAULT_SEASON_PARAM_NAME;

    public function run(
        ?string $lobby = null,
        ?string $rule = null,
        ?string $xp = null,
    ): Response|string {
        $controller = TypeHelper::instanceOf($this->controller, Controller::class);

        $params = Yii::$app->db->transaction(
            fn (Connection $db): Response|array => $this->doRun(
                $controller,
                $db,
                $lobby,
                $rule,
                $xp,
            ),
            Transaction::REPEATABLE_READ,
        );

        return $params instanceof Response
            ? $params
            : $controller->render('v3/weapons3', $params);
    }

    /**
     * @return Response|array<string, mixed>
     */
    private function doRun(
        Controller $controller,
        Connection $db,
        ?string $lobbyKey,
        ?string $ruleKey,
        ?string $xpFilter,
    ): Response|array {
        $version = $this->getVersion($db, TypeHelper::stringOrNull(Yii::$app->request->get('version')) ?? '');
        $season = $version !== null ? null : Season3Helper::getUrlTargetSeason(self::PARAM_SEASON_ID);
        $lobby = $this->getLobby($db, $lobbyKey);
        $rule = $this->getRule($db, $ruleKey);
        $xRange = $this->getXPowerRange($db, $season, $version, $lobby, $xpFilter);
        if (
            !($season !== null || $version !== null) ||
            $lobby === null ||
            $rule === null
        ) {
            $season = $season ?? Season3Helper::getCurrentSeason();
            if ($version === null && $season === null) {
                throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
            }

            return $controller->redirect(['entire/weapons3',
                'lobby' => $this->getDefaultLobbyKey($season, $version),
                'rule' => $rule->key ?? 'area',
                'version' => $version?->tag,
                self::PARAM_SEASON_ID => $season?->id,
            ]);
        }

        if ($rule->key === 'nawabari' && $lobby->key !== 'regular') {
            return $controller->redirect(['entire/weapons3',
                'lobby' => 'regular',
                'rule' => 'nawabari',
                'version' => $version?->tag,
                self::PARAM_SEASON_ID => $season?->id,
            ]);
        }

        if ($rule->key !== 'nawabari' && $lobby->key === 'regular') {
            return $controller->redirect(['entire/weapons3',
                'lobby' => $this->getDefaultLobbyKey($season, $version),
                'rule' => $rule->key,
                'version' => $version?->tag,
                self::PARAM_SEASON_ID => $season?->id,
            ]);
        }

        return [
            'data' => $this->getData($db, $season, $version, $lobby, $rule, $xRange),
            'lobbies' => $this->getLobbies($db),
            'lobby' => $lobby,
            'rule' => $rule,
            'rules' => $this->getRules($db),
            'season' => $season,
            'seasons' => Season3Helper::getSeasons(),
            'version' => $version,
            'versions' => $this->getVersions($db),
            'xRange' => $xRange,
            'xRanges' => $this->getXPowerRanges($db, $lobby, $season, $version),

            'seasonUrl' => static fn (Season3 $season): string => Url::to(
                ['entire/weapons3',
                    'lobby' => $lobby->key,
                    'rule' => $rule->key,
                    'xp' => $xRange?->id,
                    self::PARAM_SEASON_ID => $season->id,
                ],
            ),

            'ruleUrl' => fn (Rule3 $rule): string => Url::to(
                ['entire/weapons3',
                    'lobby' => $rule->key === 'nawabari'
                        ? 'regular'
                        : (
                            $lobby->key === 'regular'
                                ? $this->getDefaultLobbyKey($season, $version)
                                : $lobby->key
                        ),
                    'rule' => $rule->key,
                    'version' => $version?->tag,
                    'xp' => $xRange?->id,
                    self::PARAM_SEASON_ID => $season?->id,
                ],
            ),

            'lobbyUrl' => static fn (Lobby3 $lobby): string => Url::to(
                ['entire/weapons3',
                    'lobby' => $lobby->key,
                    'rule' => match (true) {
                        $lobby->key === 'regular' => 'nawabari',
                        $lobby->key !== 'regular' && $rule->key === 'nawabari' => 'area',
                        default => $rule->key,
                    },
                    'version' => $version?->tag,
                    'xp' => $lobby->key === 'xmatch' ? $xRange?->id : null,
                    self::PARAM_SEASON_ID => $season?->id,
                ],
            ),

            'versionUrl' => static fn (SplatoonVersion3 $version): string => Url::to(
                ['entire/weapons3',
                    'lobby' => $lobby->key,
                    'rule' => $rule->key,
                    'version' => $version->tag,
                    'xp' => $lobby->key === 'xmatch' ? $xRange?->id : null,
                ],
            ),

            'xRangeUrl' => static fn (?StatWeapon3XUsageRange $range): string => Url::to(
                ['entire/weapons3',
                    'lobby' => $lobby->key,
                    'rule' => $rule->key,
                    'version' => $version?->tag,
                    'xp' => $range?->id,
                    self::PARAM_SEASON_ID => $season?->id,
                ],
            ),
        ];
    }

    private function getLobby(Connection $db, ?string $key): ?Lobby3
    {
        if (TypeHelper::isBlank($key)) {
            return null;
        }

        return Lobby3::find()
            ->andWhere(['key' => $key])
            ->limit(1)
            ->one($db);
    }

    private function getRule(Connection $db, ?string $key): ?Rule3
    {
        if (TypeHelper::isBlank($key)) {
            return null;
        }

        return Rule3::find()
            ->andWhere(['key' => $key])
            ->limit(1)
            ->one($db);
    }

    private function getVersion(Connection $db, ?string $key): ?SplatoonVersion3
    {
        if (TypeHelper::isBlank($key)) {
            return null;
        }

        return SplatoonVersion3::find()
            ->andWhere(['tag' => $key])
            ->limit(1)
            ->one($db);
    }

    private function getDefaultLobbyKey(?Season3 $season, ?SplatoonVersion3 $version): string
    {
        if ($version !== null) {
            return version_compare($version->tag, '2.0.0', '>=') ? 'xmatch' : 'bankara_challenge';
        }

        if ($season !== null) {
            return $season->key === 'season202209' ? 'bankara_challenge' : 'xmatch';
        }

        return 'xmatch';
    }

    /**
     * @return StatWeapon3Usage[]|StatWeapon3UsagePerVersion[]|StatWeapon3XUsage[]|StatWeapon3XUsagePerVersion[]
     */
    private function getData(
        Connection $db,
        ?Season3 $season,
        ?SplatoonVersion3 $version,
        Lobby3 $lobby,
        Rule3 $rule,
        ?StatWeapon3XUsageRange $xRange,
    ): array {
        if ($version !== null) {
            if ($xRange !== null) {
                return StatWeapon3XUsagePerVersion::find()
                    ->with([
                        'weapon',
                        'weapon.special',
                        'weapon.subweapon',
                    ])
                    ->andWhere([
                        'range_id' => $xRange->id,
                        'rule_id' => $rule->id,
                        'version_group_id' => $version->group_id,
                    ])
                    ->all($db);
            }

            return StatWeapon3UsagePerVersion::find()
                ->with([
                    'weapon',
                    'weapon.special',
                    'weapon.subweapon',
                ])
                ->andWhere([
                    'lobby_id' => $lobby->id,
                    'rule_id' => $rule->id,
                    'version_id' => $version->id,
                ])
                ->all($db);
        }

        if ($season !== null && $xRange !== null) {
            return StatWeapon3XUsage::find()
                ->with([
                    'weapon',
                    'weapon.special',
                    'weapon.subweapon',
                ])
                ->andWhere([
                    'range_id' => $xRange->id,
                    'rule_id' => $rule->id,
                    'season_id' => $season->id,
                ])
                ->all($db);
        }

        if ($season !== null) {
            return StatWeapon3Usage::find()
                ->with([
                    'weapon',
                    'weapon.special',
                    'weapon.subweapon',
                ])
                ->andWhere([
                    'lobby_id' => $lobby->id,
                    'rule_id' => $rule->id,
                    'season_id' => $season->id,
                ])
                ->all($db);
        }

        return [];
    }

    /**
     * @return array<string, Lobby3>
     */
    private function getLobbies(Connection $db): array
    {
        return ArrayHelper::index(
            Lobby3::find()
                ->andWhere([
                    'key' => [
                        'bankara_challenge',
                        'regular',
                        'xmatch',
                    ],
                ])
                ->orderBy(['rank' => SORT_ASC])
                ->all($db),
            'key',
        );
    }

    /**
     * @return array<int, Rule3>
     */
    private function getRules(Connection $db): array
    {
        return ArrayHelper::index(
            Rule3::find()
                ->andWhere(['not', ['key' => 'tricolor']])
                ->orderBy(['rank' => SORT_ASC])
                ->all($db),
            'id',
        );
    }

    /**
     * @return SplatoonVersion3[]
     */
    private function getVersions(Connection $db): array
    {
        $ts = new DateTimeImmutable('now', new DateTimeZone('Etc/UTC'))
            ->setTime(0, 0, 0)
            ->sub(new DateInterval('P1D'));

        return SplatoonVersion3::find()
            ->andWhere(['<=', 'release_at', $ts->format(DateTimeInterface::ATOM)])
            ->orderBy(['release_at' => SORT_DESC])
            ->all($db);
    }

    private function getXPowerRange(
        Connection $db,
        ?Season3 $season,
        ?SplatoonVersion3 $version,
        ?Lobby3 $lobby,
        ?string $xpFilter,
    ): ?StatWeapon3XUsageRange {
        if ($season === null && $version === null) {
            return null;
        }

        $xpFilter = TypeHelper::intOrNull($xpFilter);
        if ($lobby?->key !== 'xmatch' || ($xpFilter ?? 0) === 0) {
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
                        $db->quoteValue(
                            match (true) {
                                $season !== null => $season->start_at,

                                // 新バージョンは新シーズンの少し前にリリースされるので
                                // その差を考慮して7日後を基準にする
                                $version !== null => new DateTimeImmutable($version->release_at)
                                    ->setTimezone(new DateTimeZone('Etc/UTC'))
                                    ->add(new DateInterval('P7D'))
                                    ->format(DateTimeInterface::ATOM),
                            },
                        ),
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
        Lobby3 $lobby,
        ?Season3 $season,
        ?SplatoonVersion3 $version,
    ): array {
        if ($season === null && $version === null) {
            return [];
        }

        if ($lobby->key !== 'xmatch') {
            return [];
        }

        return StatWeapon3XUsageRange::find()
            ->innerJoinWith(['term'], false)
            ->andWhere([
                '@>',
                '{{%stat_weapon3_x_usage_term}}.[[term]]',
                new Expression(
                    vsprintf('%s::TIMESTAMP(0) WITH TIME ZONE', [
                        $db->quoteValue(
                            match (true) {
                                $season !== null => $season->start_at,

                                // 新バージョンは新シーズンの少し前にリリースされるので
                                // その差を考慮して7日後を基準にする
                                $version !== null => new DateTimeImmutable($version->release_at)
                                    ->setTimezone(new DateTimeZone('Etc/UTC'))
                                    ->add(new DateInterval('P7D'))
                                    ->format(DateTimeInterface::ATOM),
                            },
                        ),
                    ]),
                ),
            ])
            ->orderBy([
                '{{%stat_weapon3_x_usage_range}}.[[x_power_range]]' => SORT_ASC,
            ])
            ->cache(86400)
            ->all($db);
    }
}
