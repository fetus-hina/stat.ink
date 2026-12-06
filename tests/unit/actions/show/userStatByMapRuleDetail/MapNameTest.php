<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\show\userStatByMapRuleDetail;

use Codeception\Test\Unit;
use app\actions\show\userStatByMapRuleDetail\MapName;

use function array_keys;
use function uasort;

final class MapNameTest extends Unit
{
    public function testCompareOrdersByNameAndThenByShortName(): void
    {
        $list = [
            'c' => new MapName('Walleye Warehouse', 'Walleye'),
            'b' => new MapName('Arowana Mall', 'Mall'),
            'a' => new MapName('Arowana Mall', 'Arowana'),
        ];
        uasort($list, MapName::compare(...));

        $this->assertSame(['a', 'b', 'c'], array_keys($list));
    }

    public function testCompareOfTheSameNames(): void
    {
        $this->assertSame(0, MapName::compare(new MapName('Mall', 'M'), new MapName('Mall', 'M')));
    }
}
