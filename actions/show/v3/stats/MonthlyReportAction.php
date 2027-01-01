<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats;

use DateTimeInterface;
use Override;
use Yii;
use app\actions\show\v3\stats\monthlyReport\GroupReport;
use app\actions\show\v3\stats\monthlyReport\LobbyReport;
use app\actions\show\v3\stats\monthlyReport\Row;
use app\components\helpers\Battle3WinLoseStats;
use app\components\helpers\TypeHelper;
use app\models\Lobby3;
use app\models\LobbyGroup3;
use app\models\Map3;
use app\models\Rule3;
use app\models\Spl3YearMonthForm;
use app\models\User;
use yii\base\Action;
use yii\db\Connection;
use yii\db\Query;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function array_filter;
use function array_map;
use function array_unique;
use function array_values;
use function implode;
use function sprintf;
use function vsprintf;

use const SORT_ASC;

final class MonthlyReportAction extends Action
{
    private const int CACHE_DURATION = 300;

    public ?User $user = null;

    #[Override]
    public function init(): void
    {
        parent::init();

        $this->user = User::find()
            ->andWhere(['screen_name' => TypeHelper::stringOrNull(Yii::$app->request->get('screen_name')) ?? ''])
            ->limit(1)
            ->one();

        if ($this->user === null) {
            throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
        }
    }

    public function run(): string|Response
    {
        $user = TypeHelper::instanceOf($this->user, User::class);
        $controller = TypeHelper::instanceOf($this->controller, Controller::class);

        $form = Yii::createObject(Spl3YearMonthForm::class);
        $form->load(Yii::$app->request->get(), '');
        if (!$form->validate()) {
            $now = $form->getCurrentTimestamp();
            return $controller->redirect([
                'show-v3/stats-monthly-report',
                'screen_name' => $user->screen_name,
                'year' => (int)$now->format('Y'),
                'month' => (int)$now->format('n'),
            ]);
        }

        $rows = $this->makeRows(Yii::$app->db, $user, $form);
        $lobbies = LobbyReport::buildList($rows);

        return $controller->render('stats/monthly-report', [
            'form' => $form,
            'groups' => GroupReport::buildList(
                LobbyGroup3::find()->orderBy(['rank' => SORT_ASC])->all(),
                $rows,
                $lobbies,
            ),
            'lobbies' => $lobbies,
            'user' => $user,
        ]);
    }

    /**
     * @return list<Row>
     */
    private function makeRows(Connection $db, User $user, Spl3YearMonthForm $form): array
    {
        $rows = $this->query($db, $user, $form);
        if ($rows === []) {
            return [];
        }

        $lobbies = Lobby3::find()->with(['group'])->indexBy('id')->all();
        $rules = Rule3::find()->with(['group'])->indexBy('id')->all();
        $maps = Map3::find()
            ->andWhere([
                'id' => array_values(
                    array_unique(
                        array_map(
                            static fn (array $row): int => TypeHelper::int($row['map_id']),
                            array_filter($rows, static fn (array $row): bool => $row['map_id'] !== null),
                        ),
                    ),
                ),
            ])
            ->indexBy('id')
            ->all();

        return array_map(
            static function (array $row) use ($lobbies, $maps, $rules): Row {
                $ruleId = TypeHelper::intOrNull($row['rule_id']);
                $mapId = TypeHelper::intOrNull($row['map_id']);
                $rule = $ruleId === null
                    ? null
                    : TypeHelper::instanceOf($rules[$ruleId] ?? null, Rule3::class);

                return new Row(
                    lobby: TypeHelper::instanceOf($lobbies[TypeHelper::int($row['lobby_id'])] ?? null, Lobby3::class),
                    rule: $rule,
                    map: $mapId === null ? null : TypeHelper::instanceOf($maps[$mapId] ?? null, Map3::class),
                    stats: Battle3WinLoseStats::fromCounts(
                        [
                            'winKnockout' => TypeHelper::int($row['winKnockout']),
                            'winTime' => TypeHelper::int($row['winTime']),
                            'winUnknown' => TypeHelper::int($row['winUnknown']),
                            'loseKnockout' => TypeHelper::int($row['loseKnockout']),
                            'loseTime' => TypeHelper::int($row['loseTime']),
                            'loseUnknown' => TypeHelper::int($row['loseUnknown']),
                        ],
                        $rule?->group->key,
                    ),
                );
            },
            $rows,
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function query(Connection $db, User $user, Spl3YearMonthForm $form): array
    {
        $from = $form->getFirstDayOfMonth();
        $to = $form->getFirstDayOfNextMonth();

        $columns = [
            'lobby_id' => '{{%battle3}}.[[lobby_id]]',
            'rule_id' => '{{%battle3}}.[[rule_id]]',
            'map_id' => '{{%battle3}}.[[map_id]]',
        ];
        foreach (Battle3WinLoseStats::COUNTERS as $key => [$isWin, $isKnockout]) {
            $columns[$key] = vsprintf('SUM(CASE WHEN %s THEN 1 ELSE 0 END)', [
                implode(' AND ', [
                    sprintf('{{%%result3}}.[[is_win]] = %s', $isWin ? 'TRUE' : 'FALSE'),
                    match ($isKnockout) {
                        null => '{{%battle3}}.[[is_knockout]] IS NULL',
                        true => '{{%battle3}}.[[is_knockout]] = TRUE',
                        false => '{{%battle3}}.[[is_knockout]] = FALSE',
                    },
                ]),
            ]);
        }

        // rule_id and map_id may be NULL: such battles are counted in the totals,
        // so that the numbers match the battle lists linked from them.
        $query = new Query()
            ->select($columns)
            ->from('{{%battle3}}')
            ->innerJoin('{{%result3}}', '{{%battle3}}.[[result_id]] = {{%result3}}.[[id]]')
            ->andWhere(['and',
                [
                    '{{%battle3}}.[[is_deleted]]' => false,
                    '{{%battle3}}.[[user_id]]' => (int)$user->id,
                    '{{%result3}}.[[aggregatable]]' => true,
                ],
                ['not', ['{{%battle3}}.[[lobby_id]]' => null]],
                // Same as DailyReportAction: the month is determined by `start_at` in the user's time zone
                ['>=', '{{%battle3}}.[[start_at]]', $from->format(DateTimeInterface::ATOM)],
                ['<', '{{%battle3}}.[[start_at]]', $to->format(DateTimeInterface::ATOM)],
                // Lets the index (user_id, end_at) be used. end_at is never earlier than start_at.
                // No upper bound on end_at: it is the upload time if the client did not send it.
                ['>=', '{{%battle3}}.[[end_at]]', $from->format(DateTimeInterface::ATOM)],
            ])
            ->groupBy([
                '{{%battle3}}.[[lobby_id]]',
                '{{%battle3}}.[[rule_id]]',
                '{{%battle3}}.[[map_id]]',
            ]);

        $command = $query->createCommand($db);

        /** @var list<array<string, mixed>> */
        return Yii::$app->cache->getOrSet(
            [__METHOD__, $command->rawSql],
            static fn (): array => $command->queryAll(),
            self::CACHE_DURATION,
        );
    }
}
