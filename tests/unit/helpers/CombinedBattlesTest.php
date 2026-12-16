<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\helpers\CombinedBattles;
use app\models\Battle2;
use app\models\Battle3;
use app\models\Salmon2;
use app\models\Salmon3;

use function strtotime;

final class CombinedBattlesTest extends Unit
{
    /**
     * @param class-string<Battle2|Battle3|Salmon2|Salmon3>|null $class
     * @param array<string, string|null> $attributes
     */
    #[DataProvider('playedAtProvider')]
    public function testGetPlayedAt(?string $class, array $attributes, ?int $expected): void
    {
        $model = $class === null ? null : new $class($attributes);
        $this->assertSame($expected, CombinedBattles::getPlayedAt($model));
    }

    /**
     * @return array<string, array{class-string<Battle2|Battle3|Salmon2|Salmon3>|null, array<string, string|null>, int|null}>
     */
    public static function playedAtProvider(): array
    {
        $created = '2026-01-02T03:04:05+00:00';
        $start = '2026-01-01T00:00:00+00:00';
        $end = '2026-01-01T00:03:00+00:00';

        return [
            'battle3 by the end' => [
                Battle3::class,
                ['start_at' => $start, 'end_at' => $end, 'created_at' => $created],
                strtotime($end),
            ],
            'battle3 without the end' => [
                Battle3::class,
                ['start_at' => $start, 'end_at' => null, 'created_at' => $created],
                strtotime($created),
            ],
            'salmon3 by the start' => [
                Salmon3::class,
                ['start_at' => $start, 'end_at' => $end, 'created_at' => $created],
                strtotime($start),
            ],
            'salmon3 without the start' => [
                Salmon3::class,
                ['start_at' => null, 'end_at' => $end, 'created_at' => $created],
                strtotime($created),
            ],
            'battle2 by the creation' => [
                Battle2::class,
                ['start_at' => $start, 'end_at' => $end, 'created_at' => $created],
                strtotime($created),
            ],
            'salmon2 by the creation' => [
                Salmon2::class,
                ['start_at' => $start, 'created_at' => $created],
                strtotime($created),
            ],
            'none' => [null, [], null],
        ];
    }
}
