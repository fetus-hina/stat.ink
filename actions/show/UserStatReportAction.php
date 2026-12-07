<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show;

use DateInterval;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use Override;
use Yii;
use app\actions\show\userStatReport\ReportRow;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use app\models\User;
use app\models\UserStatReportForm;
use yii\db\Query;
use yii\helpers\Url;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction as BaseAction;

use function usort;

final class UserStatReportAction extends BaseAction
{
    private User $user;

    #[Override]
    public function init(): void
    {
        Yii::$app->db->createCommand(
            Yii::$app->db
                ->createCommand('SET TIMEZONE TO :tz')
                ->bindValue(':tz', Yii::$app->timeZone)
                ->rawSql,
        )->execute();

        $user = User::findOne(['screen_name' => Yii::$app->request->get('screen_name')]);
        if ($user === null) {
            throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
        }
        $this->user = $user;
    }

    #[Override]
    public function run(): ?string
    {
        $now = new DateTimeImmutable()
            ->setTimezone(new DateTimeZone(Yii::$app->timeZone))
            ->setTimestamp(DateTimeHelper::requestTime());

        $request = Yii::$app->request;
        $form = UserStatReportForm::validateData([
            'year' => $request->get('year'),
            'month' => $request->get('month'),
            'maxYear' => (int)$now->format('Y'),
        ]);
        if ($form->hasErrors()) {
            $this->controller->redirect(['show/user-stat-report',
                'screen_name' => $this->user->screen_name,
                'year' => (int)$now->format('Y'),
                'month' => (int)$now->format('n'),
            ]);
            return null;
        }
        return !TypeHelper::isBlank($form->month)
            ? $this->runMonth($form)
            : $this->runYear($form);
    }

    protected function runMonth(UserStatReportForm $form): string
    {
        $tz = new DateTimeZone(Yii::$app->timeZone);

        $from = new DateTimeImmutable()
            ->setTimezone($tz)
            ->setDate((int)$form->year, (int)$form->month, 1)
            ->setTime(0, 0, 0);

        $next = new DateTimeImmutable()
            ->setTimezone($tz)
            ->setDate((int)$form->year, (int)$form->month + 1, 1)
            ->setTime(0, 0, 0);

        $to = $next->sub(new DateInterval('PT1S'));

        $prev = $from->sub(new DateInterval('P1M'));

        $upperBound = new DateTimeImmutable()
            ->setTimezone($tz)
            ->setTimestamp(DateTimeHelper::requestTime());

        $lowerBound = new DateTimeImmutable('2015-09-01T00:00:00', $tz);

        return $this->controller->render('user-stat-report-month', [
            'user' => $this->user,
            'list' => $this->query(
                $from->format(DateTime::ATOM),
                $to->format(DateTime::ATOM),
                '{{battle}}.[[at]]::date',
                $tz,
            ),
            'next' => $next <= $upperBound
                ? Url::to(['show/user-stat-report',
                    'screen_name' => $this->user->screen_name,
                    'year' => $next->format('Y'),
                    'month' => $next->format('n'),
                ], true)
                : null,
            'prev' => $prev >= $lowerBound
                ? Url::to(['show/user-stat-report',
                    'screen_name' => $this->user->screen_name,
                    'year' => $prev->format('Y'),
                    'month' => $prev->format('n'),
                ], true)
                : null,
        ]);
    }

    protected function runYear(UserStatReportForm $form): never
    {
        throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
    }

    /**
     * @param DateTimeZone $tz The time zone that the database uses for the date
     * @return list<ReportRow>
     */
    private function query(string $from, string $to, string $date, DateTimeZone $tz): array
    {
        $query = new Query()
            ->select([
                'date' => $date,
                'lobby_id' => '{{battle}}.[[lobby_id]]',
                'lobby_key' => 'MAX({{lobby}}.[[key]])',
                'lobby_name' => 'MAX({{lobby}}.[[name]])',
                'rule_key' => 'MAX({{rule}}.[[key]])',
                'rule_name' => 'MAX({{rule}}.[[name]])',
                'map_key' => 'MAX({{map}}.[[key]])',
                'map_name' => 'MAX({{map}}.[[name]])',
                'weapon_key' => 'MAX({{weapon}}.[[key]])',
                'weapon_name' => 'MAX({{weapon}}.[[name]])',
                'battles' => 'COUNT(*)',
                'wins' => 'SUM(CASE WHEN {{battle}}.[[is_win]] THEN 1 ELSE 0 END)',
                'kill' => 'SUM({{battle}}.[[kill]])',
                'death' => 'SUM({{battle}}.[[death]])',
            ])
            ->from('battle')
            ->innerJoin('lobby', '{{battle}}.[[lobby_id]] = {{lobby}}.[[id]]')
            ->innerJoin('rule', '{{battle}}.[[rule_id]] = {{rule}}.[[id]]')
            ->innerJoin('map', '{{battle}}.[[map_id]] = {{map}}.[[id]]')
            ->innerJoin('weapon', '{{battle}}.[[weapon_id]] = {{weapon}}.[[id]]')
            ->where(['and',
                ['{{battle}}.[[user_id]]' => $this->user->id],
                ['not', ['{{battle}}.[[is_win]]' => null]],
                ['not', ['{{battle}}.[[kill]]' => null]],
                ['not', ['{{battle}}.[[death]]' => null]],
                ['<>', '{{lobby}}.[[key]]', 'private'],
                ['between', '{{battle}}.[[at]]', $from, $to],
            ])
            ->groupBy([
                $date,
                '{{battle}}.[[lobby_id]]',
                '{{battle}}.[[rule_id]]',
                '{{battle}}.[[map_id]]',
                '{{battle}}.[[weapon_id]]',
            ]);
        $list = [];
        foreach ($query->createCommand()->queryAll() as $row) {
            $list[] = ReportRow::fromRow(TypeHelper::array($row), $tz);
        }
        usort($list, ReportRow::compare(...));
        return $list;
    }
}
