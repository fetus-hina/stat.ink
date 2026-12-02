<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\components\grid;

use Codeception\Test\Unit;
use MathPHP\Statistics\Correlation;
use app\components\grid\WinRateCorrelationFilter;
use app\models\StatWeapon3Usage;
use app\models\StatWeapon3UsagePerVersion;
use app\models\StatWeapon3XUsage;
use app\models\StatWeapon3XUsagePerVersion;

/**
 * Uses the database to read the schema of stat_weapon3_usage
 */
final class WinRateCorrelationFilterTest extends Unit
{
    public function testCoefficient(): void
    {
        $models = [
            self::model(10, 4, 1.0),
            self::model(20, 10, 2.0),
            self::model(10, 6, 2.5),
            self::model(40, 30, 4.0),
            self::model(10, 3, 0.5),
            self::model(9, 9, 10.0), // fewer than 10 battles: ignored
            self::model(10, 5, null), // no value: ignored
        ];

        $this->assertEqualsWithDelta(
            Correlation::r([0.4, 0.5, 0.6, 0.75, 0.3], [1.0, 2.0, 2.5, 4.0, 0.5]),
            WinRateCorrelationFilter::coefficient($models, 'avg_kill'),
            1e-9,
        );
    }

    public function testCoefficientWithClosure(): void
    {
        $models = [
            self::model(10, 4, 1.0),
            self::model(20, 10, 2.0),
            self::model(10, 6, 2.5),
            self::model(40, 30, 4.0),
            self::model(10, 3, 0.5),
        ];

        // A non-linear transform changes the coefficient, so the closure must be used
        $this->assertEqualsWithDelta(
            Correlation::r([0.4, 0.5, 0.6, 0.75, 0.3], [1.0, 4.0, 6.25, 16.0, 0.25]),
            WinRateCorrelationFilter::coefficient(
                $models,
                static fn (StatWeapon3Usage|StatWeapon3UsagePerVersion|StatWeapon3XUsage|StatWeapon3XUsagePerVersion $model): float => $model->avg_kill ** 2,
            ),
            1e-9,
        );
    }

    public function testCoefficientWithFewModels(): void
    {
        // At least 5 models are needed
        $models = [
            self::model(10, 4, 1.0),
            self::model(20, 10, 2.0),
            self::model(10, 6, 2.5),
            self::model(40, 30, 4.0),
            self::model(9, 3, 0.5),
        ];

        $this->assertNull(WinRateCorrelationFilter::coefficient($models, 'avg_kill'));
    }

    public function testCoefficientWithoutVariance(): void
    {
        // Every win rate is the same: the coefficient is undefined
        $models = [
            self::model(10, 5, 1.0),
            self::model(20, 10, 2.0),
            self::model(10, 5, 2.5),
            self::model(40, 20, 4.0),
            self::model(10, 5, 0.5),
        ];

        $this->assertNull(WinRateCorrelationFilter::coefficient($models, 'avg_kill'));
    }

    private static function model(int $battles, int $wins, ?float $avgKill): StatWeapon3Usage
    {
        return new StatWeapon3Usage([
            'battles' => $battles,
            'wins' => $wins,
            'avg_kill' => $avgKill,
        ]);
    }
}
