<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\models;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\models\Ability2Info;

final class Ability2InfoTest extends Unit
{
    public function testDamageCapKeepsTheNumberOfHitsToSplat(): void
    {
        // 2 hits for over 50: the damage must stay below 100
        $this->assertSame(99.9, Ability2Info::damageCap(60.0));
        // 3 hits for over 33.3...: below 50
        $this->assertSame(49.9, Ability2Info::damageCap(35.0));
        // 4 hits for over 25: below 33.3...
        $this->assertSame(33.3, Ability2Info::damageCap(30.0));
    }

    public function testDamageCapAtTheBoundaryBelongsToTheMoreHits(): void
    {
        // Exactly 50 is not over 50, so it has the cap of the next step
        $this->assertSame(49.9, Ability2Info::damageCap(50.0));
    }

    public function testDamageCapOfASplatInOneHitIsTheMaximum(): void
    {
        $this->assertSame(300.0, Ability2Info::damageCap(100.0));
        $this->assertSame(300.0, Ability2Info::damageCap(150.0));
    }

    #[DataProvider('provide57Format')]
    public function testGet57Format(int $primary, int $secondary, int $expected): void
    {
        $info = new Ability2Info(['primary' => $primary, 'secondary' => $secondary]);
        $this->assertSame($expected, $info->get57Format());
    }

    /**
     * @return array<string, array{int, int, int}>
     */
    public static function provide57Format(): array
    {
        return [
            'none' => [0, 0, 0],
            'typical' => [1, 2, 16],
            'the maximum' => [3, 9, 57],
            'beyond the maximum' => [5, 9, 57],
        ];
    }
}
