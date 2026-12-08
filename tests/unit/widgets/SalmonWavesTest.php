<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\widgets;

use Codeception\Test\Unit;
use ReflectionMethod;
use app\components\widgets\SalmonWaves;
use app\models\SalmonWave2;
use yii\base\View;

final class SalmonWavesTest extends Unit
{
    public function testCellValueOfClosure(): void
    {
        $widget = $this->widget();
        $wave = new SalmonWave2(['golden_egg_delivered' => 10]);
        $rowInfo = [
            'label' => '',
            'attribute' => 'golden_egg_delivered',
            'value' => static fn (SalmonWave2 $wave, int $waveNumber, SalmonWaves $widget): string => "wave {$waveNumber}",
        ];

        $this->assertSame('wave 2', $this->cellValue($widget, $rowInfo, $wave, 2));
    }

    public function testCellValueOfAttribute(): void
    {
        $widget = $this->widget();
        $wave = new SalmonWave2(['golden_egg_delivered' => 10]);

        $this->assertSame(
            10,
            $this->cellValue($widget, ['label' => '', 'attribute' => 'golden_egg_delivered'], $wave, 1),
        );
        $this->assertNull($this->cellValue($widget, ['label' => ''], $wave, 1));
    }

    public function testCellValueOfNoWave(): void
    {
        $widget = $this->widget();
        $rowInfo = [
            'label' => '',
            'value' => static fn (SalmonWave2 $wave, int $waveNumber, SalmonWaves $widget): string => 'called',
        ];

        $this->assertNull($this->cellValue($widget, $rowInfo, null, 1));
    }

    public function testTotalSkipsMissingWaves(): void
    {
        $widget = $this->widget([
            'wave1' => new SalmonWave2(['golden_egg_delivered' => 10]),
            'wave3' => new SalmonWave2(['golden_egg_delivered' => 5]),
        ]);
        $method = new ReflectionMethod($widget, 'renderTotalDataValue');

        $this->assertSame(
            '15',
            $method->invoke($widget, ['label' => '', 'attribute' => 'golden_egg_delivered', 'total' => '+']),
        );
        $this->assertSame(
            '',
            $method->invoke($widget, ['label' => '', 'attribute' => 'golden_egg_delivered']),
        );
    }

    /**
     * @param array<string, mixed> $config
     */
    private function widget(array $config = []): SalmonWaves
    {
        // Not a web view, so that init() registers no assets
        return new SalmonWaves([...$config, 'view' => new View()]);
    }

    /**
     * @param array<string, mixed> $rowInfo
     */
    private function cellValue(SalmonWaves $widget, array $rowInfo, ?SalmonWave2 $wave, int $waveNumber): mixed
    {
        return new ReflectionMethod($widget, 'renderCellValue')->invoke($widget, $rowInfo, $wave, $waveNumber);
    }
}
