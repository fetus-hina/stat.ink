<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats;

use Override;
use Yii;
use app\actions\show\v3\stats\seasonXPower\DailyXPower;
use app\components\helpers\Season3Helper;
use app\components\helpers\TypeHelper;
use app\models\Lobby3;
use app\models\Rule3;
use app\models\Season3;
use app\models\User;
use yii\base\Action;
use yii\db\Connection;
use yii\db\Query;
use yii\db\Transaction;
use yii\helpers\ArrayHelper;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function array_map;
use function array_values;

use const SORT_ASC;

final class SeasonXPowerAction extends Action
{
    public ?User $user = null;

    #[Override]
    public function init(): void
    {
        parent::init();

        $this->user = User::find()
            ->andWhere([
                'screen_name' => TypeHelper::stringOrNull(Yii::$app->request->get('screen_name')) ?? '',
            ])
            ->limit(1)
            ->one();

        if ($this->user === null) {
            throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
        }
    }

    public function run(): string|Response
    {
        $data = Yii::$app->db->transaction(
            function (Connection $db): array|Response {
                $db->createCommand("SET LOCAL timezone TO 'Etc/UTC'")->execute();

                $user = TypeHelper::instanceOf($this->user, User::class);
                if (($season = Season3Helper::getUrlTargetSeason('season')) === null) {
                    if (($season = Season3Helper::getCurrentSeason()) === null) {
                        throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
                    }

                    return TypeHelper::instanceOf($this->controller, Controller::class)
                        ->redirect(['show-v3/stats-season-x-power',
                            'screen_name' => $user->screen_name,
                            'season' => $season->id,
                        ]);
                }

                return [
                    'dailyData' => $this->makeDailyData($db, $user, $season),
                    'rules' => $this->getRules($db),
                    'season' => $season,
                    'seasons' => $this->getSeasons(),
                    'user' => $user,
                ];
            },
            Transaction::REPEATABLE_READ,
        );

        return match (true) {
            $data instanceof Response => $data,
            default => TypeHelper::instanceOf($this->controller, Controller::class)
                ->render('stats/season-x-power', $data),
        };
    }

    /**
     * @return Season3[]
     */
    private function getSeasons(): array
    {
        return Season3Helper::getSeasons(xSupported: true);
    }

    /**
     * @return Rule3[]
     */
    private function getRules(Connection $db): array
    {
        return Rule3::find()
            ->innerJoinWith(['group'], false)
            ->andWhere(['{{%rule_group3}}.[[key]]' => 'gachi'])
            ->orderBy(['{{%rule3}}.[[rank]]' => SORT_ASC])
            ->cache(86400)
            ->all($db);
    }

    /**
     * @return list<DailyXPower>
     */
    private function makeDailyData(Connection $db, User $user, Season3 $season): array
    {
        if (($rows = $this->makeDailyDataCore($db, $user, $season)) === []) {
            return [];
        }

        $list = array_map(static fn (array $row): DailyXPower => DailyXPower::fromRow($row), $rows);
        $xPowers = $this->getXPowerOfBattles(
            $db,
            $user,
            array_map(static fn (DailyXPower $daily): int => $daily->maxId, $list),
        );

        return array_map(
            static fn (DailyXPower $daily): DailyXPower => $daily->withFinal($xPowers[$daily->maxId] ?? null),
            $list,
        );
    }

    /**
     * The X Power by rule and date, without the X Power after the last battle of the day
     *
     * @return list<array<mixed>>
     */
    private function makeDailyDataCore(Connection $db, User $user, Season3 $season): array
    {
        $lobby = TypeHelper::instanceOf(
            Lobby3::find()->andWhere(['key' => 'xmatch'])->limit(1)->cache(86400)->one($db),
            Lobby3::class,
        );

        $ruleIds = ArrayHelper::getColumn(
            Rule3::find()
                ->innerJoinWith(['group'], false)
                ->andWhere(['{{%rule_group3}}.[[key]]' => 'gachi'])
                ->orderBy(['{{%rule3}}.[[id]]' => SORT_ASC])
                ->cache(86400)
                ->all($db),
            'id',
        );

        $xPower = 'COALESCE({{%battle3}}.[[x_power_after]], {{%battle3}}.[[x_power_before]])';
        $query = new Query()
            ->select([
                'rule_id' => '{{%battle3}}.[[rule_id]]',
                'date' => '({{%battle3}}.[[start_at]])::date',
                'count' => 'COUNT(*)',
                'min' => "MIN({$xPower})",
                'max' => "MAX({$xPower})",
                'avg' => "ROUND(AVG({$xPower}), 1)",
                'max_id' => 'MAX({{%battle3}}.[[id]])',
            ])
            ->from('{{%battle3}}')
            ->andWhere(['and',
                [
                    '{{%battle3}}.[[is_deleted]]' => false,
                    '{{%battle3}}.[[lobby_id]]' => $lobby->id,
                    '{{%battle3}}.[[rule_id]]' => $ruleIds,
                    '{{%battle3}}.[[user_id]]' => $user->id,
                ],
                ['not', ['{{%battle3}}.[[rule_id]]' => null]],
                ['not', ['{{%battle3}}.[[start_at]]' => null]],
                ['>=', '{{%battle3}}.[[start_at]]', $season->start_at],
                ['<', '{{%battle3}}.[[start_at]]', $season->end_at],
                ['or',
                    '{{%battle3}}.[[x_power_after]] IS NOT NULL',
                    '{{%battle3}}.[[x_power_before]] IS NOT NULL',
                ],
            ])
            ->groupBy(['{{%battle3}}.[[rule_id]]', '({{%battle3}}.[[start_at]])::date'])
            ->orderBy([
                'rule_id' => SORT_ASC,
                'date' => SORT_ASC,
            ]);
        $command = $query->createCommand($db);
        $rows = TypeHelper::array(
            Yii::$app->cache->getOrSet([$command->rawSql], static fn (): array => $command->queryAll(), 300),
        );
        return array_values(array_map(static fn (mixed $row): array => TypeHelper::array($row), $rows));
    }

    /**
     * @param int[] $idList
     * @return array<int, float>
     */
    private function getXPowerOfBattles(Connection $db, User $user, array $idList): array
    {
        $command = new Query()
            ->select([
                'id' => '{{%battle3}}.[[id]]',
                'xp' => 'COALESCE({{%battle3}}.[[x_power_after]], {{%battle3}}.[[x_power_before]])',
            ])
            ->from('{{%battle3}}')
            ->andWhere([
                'id' => $idList,
                'is_deleted' => false,
                'user_id' => $user->id,
            ])
            ->andWhere(['or',
                '{{%battle3}}.[[x_power_after]] IS NOT NULL',
                '{{%battle3}}.[[x_power_before]] IS NOT NULL',
            ])
            ->createCommand($db);
        $rows = TypeHelper::array(
            Yii::$app->cache->getOrSet([$command->rawSql], static fn (): array => $command->queryAll(), 86400),
        );
        $results = [];
        foreach ($rows as $row) {
            $row = TypeHelper::array($row);
            $results[TypeHelper::int($row['id'])] = TypeHelper::float($row['xp']);
        }

        return $results;
    }
}
