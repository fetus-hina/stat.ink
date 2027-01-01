<?php

/**
 * @copyright Copyright (C) 2016-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\internal;

use DateTime;
use DateTimeImmutable;
use Override;
use Yii;
use app\components\helpers\BattleHelper;
use app\components\helpers\TypeHelper;
use app\enums\HttpStatus;
use app\models\InternalActivityForm;
use app\models\User;
use yii\base\Action;
use yii\db\Query;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function array_keys;
use function array_map;
use function array_values;
use function implode;
use function ksort;
use function sprintf;

use const SORT_ASC;
use const SORT_STRING;

final class ActivityAction extends Action
{
    public Response $resp;

    #[Override]
    public function init(): void
    {
        parent::init();

        Yii::$app->timeZone = 'Etc/UTC';
        Yii::$app->db->setTimezone('Etc/UTC');
        $this->resp = Yii::$app->response;
        $this->resp->format = Response::FORMAT_JSON;
    }

    public function run(): void
    {
        $form = $this->getInputPseudoForm();
        if ($form->hasErrors()) {
            $this->resp->statusCode = HttpStatus::BadRequest->value;
            $this->resp->data = $form->getErrors();
            return;
        }

        if (($user = User::findOne(['screen_name' => $form->screen_name])) === null) {
            throw new NotFoundHttpException();
        }

        [$from, $to] = BattleHelper::getActivityDisplayRange();
        $this->resp->data = $this->makeData($user, $from, $to, TypeHelper::stringOrNull($form->only));
    }

    private function getInputPseudoForm(): InternalActivityForm
    {
        $req = Yii::$app->getRequest();
        return InternalActivityForm::validateData(
            [
                'screen_name' => $req->get('screen_name'),
                'only' => $req->get('only'),
            ],
        );
    }

    /**
     * @return list<array{date: string, count: int}>
     */
    private function makeData(
        User $user,
        DateTimeImmutable $from,
        DateTimeImmutable $to,
        ?string $only,
    ): array {
        return $this->reformatData($this->mergeData([
            $this->isShow('spl1', $only)
                ? $this->makeDataSplatoon1Battle($user, $from, $to)
                : [],
            $this->isShow('spl2', $only)
                ? $this->makeDataSplatoon2Battle($user, $from, $to)
                : [],
            $this->isShow('salmon2', $only)
                ? $this->makeDataSplatoon2Salmon($user, $from, $to)
                : [],
            $this->isShow('spl3', $only)
                ? $this->makeDataSplatoon3Battle($user, $from, $to)
                : [],
            $this->isShow('salmon3', $only)
                ? $this->makeDataSplatoon3Salmon($user, $from, $to)
                : [],
        ]));
    }

    private function isShow(string $kind, ?string $only): bool
    {
        if ($only === null) {
            return true;
        }

        return $kind === $only;
    }

    /**
     * @param array<string, int> $inData
     * @return list<array{date: string, count: int}>
     */
    private function reformatData(array $inData): array
    {
        return array_map(
            static fn (string $date, int $count): array => [
                'date' => $date,
                'count' => $count,
            ],
            array_keys($inData),
            array_values($inData),
        );
    }

    /**
     * @param array<array<string, mixed>> $dataList
     * @return array<string, int>
     */
    private function mergeData(array $dataList): array
    {
        $result = [];
        foreach ($dataList as $data) {
            foreach ($data as $date => $count) {
                $result[$date] = ($result[$date] ?? 0) + (TypeHelper::intOrNull($count) ?? 0);
            }
        }
        ksort($result, SORT_STRING);
        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function makeDataSplatoon1Battle(
        User $user,
        DateTimeImmutable $from,
        DateTimeImmutable $to,
    ): array {
        $date = sprintf('(CASE %s END)::date', implode(' ', [
            'WHEN {{battle}}.[[start_at]] IS NOT NULL THEN {{battle}}.[[start_at]]',
            "WHEN {{battle}}.[[end_at]] IS NOT NULL THEN {{battle}}.[[end_at]] - '3 minutes'::interval",
            "ELSE {{battle}}.[[at]] - '4 minutes'::interval",
        ]));
        $query = new Query()
            ->select([
                'date' => $date,
                'count' => 'COUNT(*)',
            ])
            ->from('battle')
            ->andWhere(['user_id' => $user->id])
            ->andWhere([
                'between',
                $date,
                $from->format(DateTime::ATOM),
                $to->format(DateTime::ATOM),
            ])
            ->groupBy([$date])
            ->orderBy(['date' => SORT_ASC]);
        return $this->listToMap($query->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function makeDataSplatoon2Battle(
        User $user,
        DateTimeImmutable $from,
        DateTimeImmutable $to,
    ): array {
        $date = sprintf('(CASE %s END)::date', implode(' ', [
            'WHEN {{battle2}}.[[start_at]] IS NOT NULL THEN {{battle2}}.[[start_at]]',
            "WHEN {{battle2}}.[[end_at]] IS NOT NULL THEN {{battle2}}.[[end_at]] - '3 minutes'::interval",
            "ELSE {{battle2}}.[[created_at]] - '4 minutes'::interval",
        ]));
        $query = new Query()
            ->select([
                'date' => $date,
                'count' => 'COUNT(*)',
            ])
            ->from('battle2')
            ->andWhere(['user_id' => $user->id])
            ->andWhere([
                'between',
                $date,
                $from->format(DateTime::ATOM),
                $to->format(DateTime::ATOM),
            ])
            ->groupBy([$date])
            ->orderBy(['date' => SORT_ASC]);
        return $this->listToMap($query->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function makeDataSplatoon2Salmon(
        User $user,
        DateTimeImmutable $from,
        DateTimeImmutable $to,
    ): array {
        $date = sprintf('(CASE %s END)::date', implode(' ', [
            'WHEN {{salmon2}}.[[start_at]] IS NOT NULL THEN {{salmon2}}.[[start_at]]',
            "ELSE {{salmon2}}.[[created_at]] - '5 minutes'::interval",
        ]));
        $query = new Query()
            ->select([
                'date' => $date,
                'count' => 'COUNT(*)',
            ])
            ->from('salmon2')
            ->andWhere(['user_id' => $user->id])
            ->andWhere([
                'between',
                $date,
                $from->format(DateTime::ATOM),
                $to->format(DateTime::ATOM),
            ])
            ->groupBy([$date])
            ->orderBy(['date' => SORT_ASC]);
        return $this->listToMap($query->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function makeDataSplatoon3Battle(
        User $user,
        DateTimeImmutable $from,
        DateTimeImmutable $to,
    ): array {
        $date = sprintf('(CASE %s END)::date', implode(' ', [
            'WHEN {{%battle3}}.[[start_at]] IS NOT NULL THEN {{%battle3}}.[[start_at]]',
            "WHEN {{%battle3}}.[[end_at]] IS NOT NULL THEN {{%battle3}}.[[end_at]] - '3 minutes'::interval",
            "ELSE {{%battle3}}.[[created_at]] - '4 minutes'::interval",
        ]));
        $query = new Query()
            ->select([
                'date' => $date,
                'count' => 'COUNT(*)',
            ])
            ->from('{{%battle3}}')
            ->andWhere([
                'user_id' => $user->id,
                'is_deleted' => false,
            ])
            ->andWhere([
                'between',
                $date,
                $from->format(DateTime::ATOM),
                $to->format(DateTime::ATOM),
            ])
            ->groupBy([$date])
            ->orderBy(['date' => SORT_ASC]);
        return $this->listToMap($query->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function makeDataSplatoon3Salmon(
        User $user,
        DateTimeImmutable $from,
        DateTimeImmutable $to,
    ): array {
        $date = sprintf('(CASE %s END)::date', implode(' ', [
            'WHEN {{%salmon3}}.[[start_at]] IS NOT NULL THEN {{%salmon3}}.[[start_at]]',
            'ELSE {{%salmon3}}.[[created_at]]',
        ]));
        $query = new Query()
            ->select([
                'date' => $date,
                'count' => 'COUNT(*)',
            ])
            ->from('{{%salmon3}}')
            ->andWhere([
                'user_id' => $user->id,
                'is_deleted' => false,
            ])
            ->andWhere([
                'between',
                $date,
                $from->format(DateTime::ATOM),
                $to->format(DateTime::ATOM),
            ])
            ->groupBy([$date])
            ->orderBy(['date' => SORT_ASC]);
        return $this->listToMap($query->all());
    }

    /**
     * @param array<mixed> $list The rows of the date and the count
     * @return array<string, int> The counts by the date
     */
    private function listToMap(array $list): array
    {
        $map = [];
        foreach ($list as $row) {
            $row = TypeHelper::array($row);
            $map[TypeHelper::string($row['date'])] = TypeHelper::int($row['count']);
        }

        return $map;
    }
}
