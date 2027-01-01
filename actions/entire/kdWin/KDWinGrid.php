<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\kdWin;

use function array_fill;
use function min;

/**
 * The battles and the wins by kills and deaths, for the win rates by kills and deaths
 */
final class KDWinGrid
{
    /**
     * @param iterable<array{kill: int, death: int, battle: int, win: int}> $rows
     * @param int $limit kills and deaths over the limit count as the limit (16 means "16+")
     * @return array<int, array<int, array{battle: int, win: int}>> indexed by kills, then by deaths, 0 to $limit
     */
    public static function build(iterable $rows, int $limit): array
    {
        $grid = array_fill(0, $limit + 1, array_fill(0, $limit + 1, ['battle' => 0, 'win' => 0]));
        foreach ($rows as $row) {
            $kill = min($limit, $row['kill']);
            $death = min($limit, $row['death']);
            $grid[$kill][$death] = [
                'battle' => $grid[$kill][$death]['battle'] + $row['battle'],
                'win' => $grid[$kill][$death]['win'] + $row['win'],
            ];
        }

        return $grid;
    }
}
