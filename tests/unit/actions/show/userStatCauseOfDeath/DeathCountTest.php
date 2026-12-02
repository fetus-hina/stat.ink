<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\show\userStatCauseOfDeath;

use Codeception\Test\Unit;
use app\actions\show\userStatCauseOfDeath\DeathCount;

use function array_map;

final class DeathCountTest extends Unit
{
    public function testSortOrdersByCountDescending(): void
    {
        $sorted = DeathCount::sort([
            new DeathCount('a', 1),
            new DeathCount('b', 3),
            new DeathCount('c', 2),
        ]);

        $this->assertSame(['b', 'c', 'a'], self::names($sorted));
    }

    public function testSortOrdersTiesByNameIgnoringCase(): void
    {
        $sorted = DeathCount::sort([
            new DeathCount('Splattershot', 2),
            new DeathCount('aerospray', 2),
            new DeathCount('Fall', 5),
            new DeathCount('Blaster', 2),
        ]);

        $this->assertSame(['Fall', 'aerospray', 'Blaster', 'Splattershot'], self::names($sorted));
    }

    public function testSortReturnsEmptyListAsIs(): void
    {
        $this->assertSame([], DeathCount::sort([]));
    }

    /**
     * @param list<DeathCount> $list
     * @return list<string>
     */
    private static function names(array $list): array
    {
        return array_map(static fn (DeathCount $row): string => $row->name, $list);
    }
}
