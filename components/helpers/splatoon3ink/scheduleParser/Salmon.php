<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\splatoon3ink\scheduleParser;

use app\components\helpers\TypeHelper;
use app\components\helpers\splatoon3ink\ScheduleParser;
use app\models\Map3;
use app\models\SalmonKing3;
use app\models\SalmonMap3;
use app\models\SalmonRandom3;
use app\models\SalmonWeapon3;
use app\models\api\v3\postBattle\TypeHelperTrait;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

use function array_map;
use function array_values;
use function is_string;

/**
 * @phpstan-import-type SalmonSchedule from ScheduleParser
 */
trait Salmon
{
    use Common;
    use TypeHelperTrait;

    /**
     * @param array<mixed> $nodes
     * @return list<SalmonSchedule>
     */
    protected static function salmon(array $nodes, bool $isBigRun): array
    {
        return array_values(
            array_map(
                static fn (mixed $schedule): array => self::processSalmonSchedule(TypeHelper::array($schedule), $isBigRun),
                $nodes,
            ),
        );
    }

    /**
     * @param array<mixed> $schedule
     * @return SalmonSchedule
     */
    private static function processSalmonSchedule(array $schedule, bool $isBigRun): array
    {
        return [
            'startAt' => self::parseTimestamp(TypeHelper::string(ArrayHelper::getValue($schedule, 'startTime'))),
            'endAt' => self::parseTimestamp(TypeHelper::string(ArrayHelper::getValue($schedule, 'endTime'))),
            'map_id' => self::parseSalmonStage(
                TypeHelper::string(ArrayHelper::getValue($schedule, 'setting.coopStage.name')),
                $isBigRun,
            ),
            'king' => self::parseSalmonKing(
                ArrayHelper::getValue($schedule, 'setting.boss.name'),
            ),
            'weapons' => array_map(
                static fn (mixed $info): ?ActiveRecord => self::parseSalmonWeapon(TypeHelper::array($info)),
                TypeHelper::array(ArrayHelper::getValue($schedule, 'setting.weapons')),
            ),
            'is_random_map' => ArrayHelper::getValue($schedule, 'setting.coopStage.name') === 'Multiple Sites',
        ];
    }

    private static function parseSalmonStage(string $stageName, bool $isBigRun): ?int
    {
        if (!$isBigRun) {
            return SalmonMap3::find()
                ->andWhere(['name' => $stageName])
                ->limit(1)
                ->one()
                ?->id;
        }

        return Map3::find()
            ->andWhere(['name' => $stageName])
            ->limit(1)
            ->one()
            ?->id;
    }

    private static function parseSalmonKing(mixed $kingName): ?SalmonKing3
    {
        if (!is_string($kingName)) {
            return null;
        }

        return SalmonKing3::find()
            ->andWhere(['name' => $kingName])
            ->limit(1)
            ->one();
    }

    /**
     * @param array<mixed> $info
     * @return SalmonWeapon3|SalmonRandom3|null
     */
    private static function parseSalmonWeapon(array $info): ?ActiveRecord
    {
        // the JSON does not contain ID value. Let's find by English name

        $name = ArrayHelper::getValue($info, 'name');
        if (!is_string($name)) {
            return null;
        }

        if ($name === 'Random') {
            return SalmonRandom3::find()
                ->andWhere([
                    'key' => match (ArrayHelper::getValue($info, '__splatoon3ink_id')) {
                        '6e17fbe20efecca9', '747937841598fff7', '9d04354f179ebf6f', 'edcfecb7e8acd1a7' => 'random_rare',
                        default => 'random',
                    },
                ])
                ->limit(1)
                ->one();
        }

        return SalmonWeapon3::find()
            ->andWhere(['name' => $name])
            ->limit(1)
            ->one();
    }
}
