<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\widgets;

use Codeception\Test\Unit;
use ReflectionMethod;
use app\components\widgets\SalmonPlayers;
use app\models\SalmonPlayer2;

final class SalmonPlayersTest extends Unit
{
    public function testCellValueOfClosure(): void
    {
        $widget = new SalmonPlayers();
        $player = new SalmonPlayer2(['name' => 'Alice']);
        $rowInfo = [
            'label' => '',
            'attribute' => 'name',
            'value' => static fn (SalmonPlayer2 $player, SalmonPlayers $widget): string => "<{$player->name}>",
        ];

        $this->assertSame('<Alice>', $this->cellValue($widget, $rowInfo, $player));
    }

    public function testCellValueOfAttribute(): void
    {
        $widget = new SalmonPlayers();
        $player = new SalmonPlayer2(['name' => 'Alice']);

        $this->assertSame('Alice', $this->cellValue($widget, ['label' => '', 'attribute' => 'name'], $player));
        $this->assertNull($this->cellValue($widget, ['label' => ''], $player));
    }

    public function testCellValueOfAttributeIsNotCalled(): void
    {
        // A value read through the attribute is data, even when it names a function
        $widget = new SalmonPlayers();
        $player = new SalmonPlayer2(['name' => 'time']);

        $this->assertSame('time', $this->cellValue($widget, ['label' => '', 'attribute' => 'name'], $player));
    }

    /**
     * @param array<string, mixed> $rowInfo
     */
    private function cellValue(SalmonPlayers $widget, array $rowInfo, SalmonPlayer2 $player): mixed
    {
        return new ReflectionMethod($widget, 'renderCellValue')->invoke($widget, $rowInfo, $player);
    }
}
