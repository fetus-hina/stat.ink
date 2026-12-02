<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\models;

use Codeception\Test\Unit;
use app\models\Ability3;
use app\models\Ability3Power;

use function array_map;

/**
 * Uses the database to read the schema of ability3
 */
final class Ability3PowerTest extends Unit
{
    public function testSummarize(): void
    {
        $powers = Ability3Power::summarize(self::abilities(), [
            ['swim_speed_up', ['ink_saver_main', 'swim_speed_up', null]],
            ['comeback', ['swim_speed_up', 'unknown_key', 'ink_saver_main']],
            ['ink_saver_main', ['quick_respawn', 'quick_respawn', 'quick_respawn']],
        ]);

        // Main-only abilities last, then by AP, mains, subs and rank
        $this->assertSame(
            [
                ['ink_saver_main', 1, 2, 16],
                ['swim_speed_up', 1, 2, 16],
                ['quick_respawn', 0, 3, 9],
                ['comeback', 1, 0, 0],
            ],
            self::flatten($powers),
        );
    }

    public function testDoubler(): void
    {
        // Ability Doubler counts each sub twice
        $powers = Ability3Power::summarize(self::abilities(), [
            ['ability_doubler', ['quick_respawn', 'quick_respawn', 'swim_speed_up']],
        ]);

        $this->assertSame(
            [
                ['quick_respawn', 0, 4, 12],
                ['swim_speed_up', 0, 2, 6],
                ['ability_doubler', 1, 0, 0],
            ],
            self::flatten($powers),
        );
    }

    public function testMainOnlyAbilityOnSub(): void
    {
        // A main-only ability is never counted as a sub
        $powers = Ability3Power::summarize(self::abilities(), [
            [null, ['comeback', null, null]],
        ]);

        $this->assertSame([], $powers);
    }

    /**
     * @return array<string, Ability3>
     */
    private static function abilities(): array
    {
        $list = [];
        foreach (
            [
                ['ink_saver_main', 1, false],
                ['swim_speed_up', 2, false],
                ['quick_respawn', 3, false],
                ['comeback', 4, true],
                ['ability_doubler', 5, true],
            ] as [$key, $rank, $primaryOnly]
        ) {
            $list[$key] = new Ability3([
                'key' => $key,
                'name' => $key,
                'rank' => $rank,
                'primary_only' => $primaryOnly,
            ]);
        }
        return $list;
    }

    /**
     * @param list<Ability3Power> $powers
     * @return list<array{string, int, int, int}>
     */
    private static function flatten(array $powers): array
    {
        return array_map(
            static fn (Ability3Power $power): array => [$power->ability->key, $power->main, $power->sub, $power->ap()],
            $powers,
        );
    }
}
