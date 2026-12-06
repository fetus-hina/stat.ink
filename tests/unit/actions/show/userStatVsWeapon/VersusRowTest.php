<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\show\userStatVsWeapon;

use Codeception\Test\Unit;
use app\actions\show\userStatVsWeapon\VersusRow;

use function array_map;
use function usort;

final class VersusRowTest extends Unit
{
    public function testRates(): void
    {
        $row = new VersusRow('sshooter', 'Splattershot');
        $row->battles = 4;
        $row->wins = 3;
        $row->deaths = 6;
        $row->updateRates();

        $this->assertSame(75, $row->win_pct);
        $this->assertSame(1.5, $row->deaths_per_game);
    }

    public function testRatesWithoutBattles(): void
    {
        // A death reason that is not a weapon has no battles
        $row = new VersusRow('oob', 'Out of Bounds');
        $row->deaths = 2;
        $row->updateRates();

        $this->assertNull($row->win_pct);
        $this->assertNull($row->deaths_per_game);

        $row->battles = 0;
        $row->wins = 0;
        $row->updateRates();

        $this->assertNull($row->win_pct);
        $this->assertNull($row->deaths_per_game);
    }

    public function testCompare(): void
    {
        $rows = [
            self::row('b', 'beta', battles: 2, wins: 1),
            self::row('n2', 'No battles 2'),
            self::row('a', 'Alpha', battles: 2, wins: 1),
            self::row('h', 'high', battles: 2, wins: 2),
            self::row('n1', 'no battles 1'),
        ];
        usort($rows, VersusRow::compare(...));

        // Higher win % first, then by name (case-insensitive), and rows without a win % last
        $this->assertSame(
            ['h', 'a', 'b', 'n1', 'n2'],
            array_map(static fn (VersusRow $row): string => $row->weapon_key, $rows),
        );
    }

    private static function row(string $key, string $name, ?int $battles = null, ?int $wins = null): VersusRow
    {
        $row = new VersusRow($key, $name);
        $row->battles = $battles;
        $row->wins = $wins;
        $row->updateRates();
        return $row;
    }
}
