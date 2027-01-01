<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\knockout;

/**
 * The battles and the knockouts, such as on a stage in a mode
 */
final readonly class KnockoutCount
{
    public function __construct(
        public int $battles,
        public int $knockouts,
    ) {
    }

    /**
     * @param iterable<self> $counts
     */
    public static function sum(iterable $counts): self
    {
        $battles = 0;
        $knockouts = 0;
        foreach ($counts as $count) {
            $battles += $count->battles;
            $knockouts += $count->knockouts;
        }

        return new self($battles, $knockouts);
    }

    /**
     * Returns the data of the pie chart (the "data-json" of the .pie-flot-container)
     *
     * @return array{battle: int, ko: int}
     */
    public function pieData(): array
    {
        return [
            'battle' => $this->battles,
            'ko' => $this->knockouts,
        ];
    }
}
