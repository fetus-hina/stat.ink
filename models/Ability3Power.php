<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use function array_filter;
use function array_values;
use function usort;

/**
 * How many times an ability is equipped on a player's gear (Splatoon 3)
 */
final class Ability3Power
{
    public int $main = 0;
    public int $sub = 0;

    public function __construct(
        public readonly Ability3 $ability,
    ) {
    }

    /**
     * Ability points: 10 for a main and 3 for a sub, or 0 for a main-only ability
     */
    public function ap(): int
    {
        return $this->ability->primary_only ? 0 : $this->main * 10 + $this->sub * 3;
    }

    /**
     * Sums up the abilities of the gear, main-only abilities last
     *
     * @param array<string, Ability3> $abilities Indexed by the key
     * @param list<array{string|null, array<string|null>}> $gears The keys of the main and the subs of each gear
     * @return list<self> Only the equipped abilities
     */
    public static function summarize(array $abilities, array $gears): array
    {
        $powers = [];
        $get = static function (?string $key) use ($abilities, &$powers): ?self {
            if ($key === null || !isset($abilities[$key])) {
                return null;
            }
            return $powers[$key] ??= new self($abilities[$key]);
        };

        foreach ($gears as [$mainKey, $subKeys]) {
            $main = $get($mainKey);
            if ($main !== null) {
                $main->main++;
            }

            // Ability Doubler counts each sub twice
            $count = $mainKey === 'ability_doubler' ? 2 : 1;
            foreach ($subKeys as $subKey) {
                $sub = $get($subKey);
                if ($sub !== null && !$sub->ability->primary_only) {
                    $sub->sub += $count;
                }
            }
        }

        $list = array_values(array_filter($powers, static fn (self $power): bool => $power->main > 0 || $power->sub > 0));
        usort($list, self::compare(...));
        return $list;
    }

    private static function compare(self $a, self $b): int
    {
        return $a->ability->primary_only <=> $b->ability->primary_only
            ?: $b->ap() <=> $a->ap()
            ?: $b->main <=> $a->main
            ?: $b->sub <=> $a->sub
            ?: $a->ability->rank <=> $b->ability->rank;
    }
}
