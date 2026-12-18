<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands\splatoon3Ink;

use DateTimeImmutable;
use DateTimeInterface;
use LogicException;
use Yii;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\splatoon3ink\ScheduleParser;
use app\models\SalmonKing3;
use app\models\SalmonRandom3;
use app\models\SalmonSchedule3;
use app\models\SalmonScheduleWeapon3;
use app\models\SalmonWeapon3;
use yii\console\ExitCode;
use yii\db\Connection;

use function array_filter;
use function array_merge;
use function array_values;
use function count;
use function vfprintf;

use const SORT_ASC;
use const STDERR;

/**
 * @phpstan-import-type Schedules from ScheduleParser
 */
trait UpdateSalmonSchedule
{
    private const string RANDOM_MAP = 'random';

    /**
     * @param Schedules $schedules
     */
    protected function updateSalmonSchedule(array $schedules): int
    {
        $hasError = false;
        foreach ($schedules['salmon_regular'] as $info) {
            if (
                !$this->registerSalmonSchedule(
                    startAt: DateTimeHelper::fromTimestamp($info['startAt']),
                    endAt: DateTimeHelper::fromTimestamp($info['endAt']),
                    mapId: $info['map_id'] === null && $info['is_random_map']
                        ? self::RANDOM_MAP
                        : $info['map_id'],
                    king: $info['king'],
                    weapons: $info['weapons'],
                    isBigRun: false,
                    isEggstraWork: false,
                )
            ) {
                $hasError = true;
            }
        }

        foreach ($schedules['salmon_bigrun'] as $info) {
            if (
                !$this->registerSalmonSchedule(
                    startAt: DateTimeHelper::fromTimestamp($info['startAt']),
                    endAt: DateTimeHelper::fromTimestamp($info['endAt']),
                    mapId: $info['map_id'] === null && $info['is_random_map']
                        ? self::RANDOM_MAP
                        : $info['map_id'],
                    king: $info['king'],
                    weapons: $info['weapons'],
                    isBigRun: true,
                    isEggstraWork: false,
                )
            ) {
                $hasError = true;
            }
        }

        foreach ($schedules['salmon_eggstra'] as $info) {
            if (
                !$this->registerSalmonSchedule(
                    startAt: DateTimeHelper::fromTimestamp($info['startAt']),
                    endAt: DateTimeHelper::fromTimestamp($info['endAt']),
                    mapId: $info['map_id'] === null && $info['is_random_map']
                        ? self::RANDOM_MAP
                        : $info['map_id'],
                    king: null, // $info['king'],
                    weapons: $info['weapons'],
                    isBigRun: false,
                    isEggstraWork: true,
                )
            ) {
                $hasError = true;
            }
        }

        return $hasError ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
    }

    /**
     * @param int|self::RANDOM_MAP|null $mapId
     * @param array<SalmonWeapon3|SalmonRandom3|null> $weapons
     */
    private function registerSalmonSchedule(
        DateTimeImmutable $startAt,
        DateTimeImmutable $endAt,
        int|string|null $mapId,
        ?SalmonKing3 $king,
        array $weapons,
        bool $isBigRun,
        bool $isEggstraWork,
    ): bool {
        return Yii::$app->db->transaction(
            function (Connection $db) use ($startAt, $endAt, $mapId, $king, $weapons, $isBigRun, $isEggstraWork): bool {
                // 既にデータが正しく保存されている
                if (
                    $this->isSalmonScheduleRegistered(
                        $startAt,
                        $endAt,
                        $mapId,
                        $king,
                        $weapons,
                        $isBigRun,
                        $isEggstraWork,
                    )
                ) {
                    return true;
                }

                if (
                    $this->cleanUpSalmonSchedule($startAt, $isEggstraWork) &&
                    $this->registerSalmonScheduleImpl(
                        $startAt,
                        $endAt,
                        $mapId,
                        $king,
                        $weapons,
                        $isBigRun,
                        $isEggstraWork,
                    )
                ) {
                    vfprintf(STDERR, "Salmon run schedule registered, %s, %s, period=%s - %s\n", [
                        $isEggstraWork ? 'eggstra' : 'standard',
                        $isBigRun ? 'bigrun' : 'standard',
                        $startAt->format(DateTimeInterface::ATOM),
                        $endAt->format(DateTimeInterface::ATOM),
                    ]);

                    return true;
                }

                ($db->transaction ?? throw new LogicException('No active transaction'))

                    ->rollBack();
                return false;
            },
        );
    }

    /**
     * @param int|self::RANDOM_MAP|null $mapId
     * @param array<SalmonWeapon3|SalmonRandom3|null> $weapons
     */
    private function isSalmonScheduleRegistered(
        DateTimeImmutable $startAt,
        DateTimeImmutable $endAt,
        int|string|null $mapId,
        ?SalmonKing3 $king,
        array $weapons,
        bool $isBigRun,
        bool $isEggstraWork,
    ): bool {
        $schedule = SalmonSchedule3::find()
            ->andWhere([
                'end_at' => $endAt->format(DateTimeInterface::ATOM),
                'is_eggstra_work' => $isEggstraWork,
                'king_id' => $king->id ?? null,
                'start_at' => $startAt->format(DateTimeInterface::ATOM),
            ])
            ->andWhere(
                match ([$isBigRun, $mapId === self::RANDOM_MAP]) {
                    // ランダムマップビッグラン
                    [true, true] => [
                        'big_map_id' => null,
                        'is_random_map_big_run' => true,
                    ],
                    // 通常マップビッグラン
                    [true, false] => [
                        'big_map_id' => $mapId,
                        'is_random_map_big_run' => false,
                    ],
                    // 非ビッグラン
                    // ランダムが実装された場合は、Big Runと同様の処理を行うように変更する必要がある
                    default => [
                        'big_map_id' => null,
                        'is_random_map_big_run' => false,
                        'map_id' => $mapId,
                    ],
                },
            )
            ->limit(1)
            ->one();
        if ($schedule === null) {
            // データないか何かおかしい
            return false;
        }

        $dbWeapons = SalmonScheduleWeapon3::find()
            ->andWhere(['schedule_id' => $schedule->id])
            ->orderBy(['id' => SORT_ASC])
            ->all();

        // 知らないブキを削除する
        // 新シーズン切り替えで新ブキが追加された場合に null が入るので、
        // これを無視しないと、無限に再設定を繰り返してしまう
        $weapons = array_values(
            array_filter($weapons, static fn ($v): bool => $v !== null),
        );

        if (count($dbWeapons) !== count($weapons)) {
            // 個数が一致しないはずがない
            return false;
        }

        foreach ($weapons as $i => $weapon) {
            if ($weapon instanceof SalmonWeapon3) {
                if ($dbWeapons[$i]->weapon_id !== $weapon->id) {
                    return false;
                }
            } elseif ($weapon instanceof SalmonRandom3) {
                if ($dbWeapons[$i]->random_id !== $weapon->id) {
                    return false;
                }
            } else {
                throw new LogicException();
            }
        }

        return true;
    }

    private function cleanUpSalmonSchedule(DateTimeImmutable $startAt, bool $isEggstraWork): bool
    {
        $model = SalmonSchedule3::find()
            ->andWhere([
                'start_at' => $startAt->format(DateTimeInterface::ATOM),
                'is_eggstra_work' => $isEggstraWork,
            ])
            ->limit(1)
            ->one();
        if ($model === null) {
            return true;
        }

        SalmonScheduleWeapon3::deleteAll(['schedule_id' => $model->id]);
        $model->delete();

        return true;
    }

    /**
     * @param int|self::RANDOM_MAP|null $mapId
     * @param array<SalmonWeapon3|SalmonRandom3|null> $weapons
     */
    private function registerSalmonScheduleImpl(
        DateTimeImmutable $startAt,
        DateTimeImmutable $endAt,
        int|string|null $mapId,
        ?SalmonKing3 $king,
        array $weapons,
        bool $isBigRun,
        bool $isEggstraWork,
    ): bool {
        $attributes = [
            'big_map_id' => null,
            'end_at' => $endAt->format(DateTimeInterface::ATOM),
            'is_eggstra_work' => $isEggstraWork,
            'is_random_map_big_run' => false,
            'king_id' => $king->id ?? null,
            'map_id' => null,
            'start_at' => $startAt->format(DateTimeInterface::ATOM),
        ];

        if ($isBigRun) {
            if ($mapId === self::RANDOM_MAP) {
                $attributes['is_random_map_big_run'] = true;
            } else {
                $attributes['big_map_id'] = $mapId;
            }
        } else {
            // ランダムマップが実装された場合は、Big Runと同様の処理を行うように変更する必要がある
            $attributes['map_id'] = match ($mapId) {
                self::RANDOM_MAP => null,
                default => $mapId,
            };
        }

        $schedule = Yii::createObject(
            array_merge(
                ['class' => SalmonSchedule3::class],
                $attributes,
            ),
        );
        if (!$schedule->save()) {
            return false;
        }

        foreach ($weapons as $weapon) {
            $model = Yii::createObject([
                'class' => SalmonScheduleWeapon3::class,
                'schedule_id' => $schedule->id,
            ]);
            if ($weapon instanceof SalmonWeapon3) {
                $model->weapon_id = $weapon->id;
            } elseif ($weapon instanceof SalmonRandom3) {
                $model->random_id = $weapon->id;
            } elseif ($weapon === null) {
                continue;
            } else {
                throw new LogicException();
            }

            if (!$model->save()) {
                return false;
            }
        }

        return true;
    }
}
