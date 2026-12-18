<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\entire\users;

use Codeception\Test\Unit;
use TypeError;
use app\actions\entire\users\AgentTotal;

use function array_map;

final class AgentTotalTest extends Unit
{
    public function testFromRow(): void
    {
        $this->assertEquals(
            new AgentTotal('s3s', 120, 30, 1000, 2000),
            AgentTotal::fromRow([
                'name' => 's3s',
                'battles' => '120',
                'users' => 30,
                'min_id' => '1000',
                'max_id' => 2000,
            ]),
        );
    }

    public function testFromRowRejectsMissingColumn(): void
    {
        $this->expectException(TypeError::class);
        AgentTotal::fromRow([
            'name' => 's3s',
            'battles' => 120,
            'users' => 30,
            'min_id' => 1000,
        ]);
    }

    public function testSortByBattlesThenUsers(): void
    {
        $sorted = AgentTotal::sort([
            new AgentTotal('a', 10, 5, 1, 10),
            new AgentTotal('b', 20, 1, 2, 20),
            new AgentTotal('c', 10, 8, 3, 30),
        ]);

        $this->assertSame(['b', 'c', 'a'], self::names($sorted));
    }

    public function testSortTiesPutTheLaterFirstIdFirst(): void
    {
        $sorted = AgentTotal::sort([
            new AgentTotal('older', 10, 5, 100, 200),
            new AgentTotal('newer', 10, 5, 150, 160),
        ]);

        $this->assertSame(['newer', 'older'], self::names($sorted));
    }

    public function testSortEmpty(): void
    {
        $this->assertSame([], AgentTotal::sort([]));
    }

    /**
     * @param list<AgentTotal> $list
     * @return list<string>
     */
    private static function names(array $list): array
    {
        return array_map(static fn (AgentTotal $row): string => $row->name, $list);
    }
}
