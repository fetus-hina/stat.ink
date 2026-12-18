<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands\splatoon3Ink;

use DateTimeInterface;
use LogicException;
use RuntimeException;
use UnexpectedValueException;
use Yii;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\splatoon3ink\ScheduleParser;
use app\models\Splatfest3;
use app\models\SplatfestTeam3;
use yii\console\ExitCode;
use yii\db\Connection;
use yii\db\Transaction;

/**
 * @phpstan-import-type Festival from ScheduleParser
 * @phpstan-import-type FestivalTeam from ScheduleParser
 */
trait UpdateSplatfestSchedule
{
    /**
     * @param array<string, Festival> $festivals
     */
    protected function updateSplatfestSchedule(array $festivals): int
    {
        return Yii::$app->db->transaction(
            function (Connection $db) use ($festivals): int {
                foreach ($festivals as $key => $node) {
                    if (!$this->registerSplatfestSchedule($key, $node)) {
                        ($db->transaction ?? throw new LogicException('No active transaction'))
                            ->rollBack();
                        return ExitCode::UNSPECIFIED_ERROR;
                    }
                }

                return ExitCode::OK;
            },
            Transaction::REPEATABLE_READ,
        );
    }

    /**
     * @param Festival $festData
     */
    private function registerSplatfestSchedule(string $key, array $festData): bool
    {
        $model = $this->registerSplatfestBaseData($key, $festData);
        foreach ($festData['teams'] as $teamKey => $teamData) {
            if (!$this->registerSplatfestTeam($model, $teamKey, $teamData)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param Festival $festData
     */
    private function registerSplatfestBaseData(string $key, array $festData): Splatfest3
    {
        $model = Splatfest3::find()
            ->andWhere(['key' => $key])
            ->limit(1)
            ->one();
        if ($model === null) {
            $model = Yii::createObject([
                'class' => Splatfest3::class,
                'key' => $key,
            ]);
        }

        if ($model->name !== $festData['title']) {
            $model->name = $festData['title'];
        }

        if (DateTimeHelper::parse($model->start_at)?->getTimestamp() !== $festData['startAt']) {
            $model->start_at = DateTimeHelper::fromTimestamp($festData['startAt'])->format(DateTimeInterface::ATOM);
        }

        if (DateTimeHelper::parse($model->end_at)?->getTimestamp() !== $festData['endAt']) {
            $model->end_at = DateTimeHelper::fromTimestamp($festData['endAt'])->format(DateTimeInterface::ATOM);
        }

        if ($model->dirtyAttributes !== []) {
            if (!$model->save()) {
                throw new RuntimeException('Failed to save Splatfest3');
            }
        }

        return $model;
    }

    /**
     * @param FestivalTeam $teamData
     */
    private function registerSplatfestTeam(Splatfest3 $fest, string $teamKey, array $teamData): bool
    {
        $campId = match ($teamKey) {
            'alpha' => 1,
            'bravo' => 2,
            'charlie' => 3,
            default => throw new UnexpectedValueException('Unknown team key: ' . $teamKey),
        };

        $model = SplatfestTeam3::find()
            ->andWhere([
                'fest_id' => $fest->id,
                'camp_id' => $campId,
            ])
            ->limit(1)
            ->one();
        if ($model === null) {
            $model = Yii::createObject([
                'class' => SplatfestTeam3::class,
                'fest_id' => $fest->id,
                'camp_id' => $campId,
            ]);
        }

        if ($model->name !== $teamData['name']) {
            $model->name = $teamData['name'];
        }

        if ($model->color !== $teamData['color']) {
            $model->color = $teamData['color'];
        }

        if ($model->dirtyAttributes !== []) {
            if (!$model->save()) {
                throw new RuntimeException('Failed to save SplatfestTeam3');
            }
        }

        return true;
    }
}
