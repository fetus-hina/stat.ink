<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\weapons;

use app\actions\entire\KeyName;
use app\components\helpers\KillRatio;

use function array_values;
use function pow;
use function strnatcasecmp;
use function usort;

/**
 * The stats of the weapons of Splatoon that share a sub weapon or a special weapon
 *
 * The averages, rates and kill ratio are set only when the group has players. The rates are
 * fractions, not percentages, unlike weapons2\GroupStats for Splatoon 2, which has the same
 * aggregation in percentages.
 */
final class GroupStats
{
    public int $count = 0;
    public int $sum_kill = 0;
    public int $sum_death = 0;
    public int $win_count = 0;
    public ?float $avg_kill = null;
    public ?float $avg_death = null;
    public ?float $kr = null;
    public ?float $wp = null;
    public ?float $encounter_3 = null;
    public ?float $encounter_4 = null;
    public ?float $encounter_r = null;

    public function __construct(
        public string $name,
    ) {
    }

    /**
     * Groups the weapons and sums up their stats
     *
     * Sorted by the players, win %, kills and deaths (all descending), and then by the name.
     *
     * @param list<WeaponEntry> $weapons
     * @param int $playerCount The players of all the weapons, for the encounter rates (left null when 0)
     * @param callable(WeaponEntry): KeyName $groupOf
     * @param list<KeyName> $groups The groups to list even without players
     * @return list<self>
     */
    public static function aggregate(array $weapons, int $playerCount, callable $groupOf, array $groups = []): array
    {
        /** @var array<string, self> $ret */
        $ret = [];
        foreach ($groups as $group) {
            $ret[$group->key] = new self($group->name);
        }

        foreach ($weapons as $weapon) {
            $group = $groupOf($weapon);
            $o = $ret[$group->key] ??= new self($group->name);
            $o->count += $weapon->count;
            $o->sum_kill += $weapon->sum_kill;
            $o->sum_death += $weapon->sum_death;
            $o->win_count += $weapon->win_count;
        }

        foreach ($ret as $o) {
            if ($o->count > 0) {
                $o->avg_kill = $o->sum_kill / $o->count;
                $o->avg_death = $o->sum_death / $o->count;
                $o->wp = $o->win_count / $o->count;
                $o->kr = KillRatio::fromCounts($o->sum_kill, $o->sum_death);
                if ($playerCount > 0) {
                    $encounterRate = $o->count / $playerCount;
                    $o->encounter_3 = 1 - pow(1 - $encounterRate, 3);
                    $o->encounter_4 = 1 - pow(1 - $encounterRate, 4);
                    $o->encounter_r = $encounterRate;
                }
            }
        }

        $ret = array_values($ret);
        usort($ret, static fn (self $a, self $b): int => $b->count <=> $a->count
            ?: ($b->wp ?? 0) <=> ($a->wp ?? 0)
            ?: ($b->avg_kill ?? 0) <=> ($a->avg_kill ?? 0)
            ?: ($b->avg_death ?? 0) <=> ($a->avg_death ?? 0)
            ?: strnatcasecmp($a->name, $b->name));
        return $ret;
    }
}
