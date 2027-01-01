<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\kdWin;

/**
 * The battles and wins of a mode by the kills and the deaths
 */
final readonly class RuleKDWin
{
    /**
     * @param string $name The translated name of the mode
     * @param array<int, array<int, array{battle: int, win: int}>> $data Indexed by the kills, then by the
     *   deaths
     */
    public function __construct(
        public string $key,
        public string $name,
        public array $data,
    ) {
    }
}
