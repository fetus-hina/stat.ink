<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\battleSummarizer;

use app\components\helpers\TypeHelper;

use const INF;

/**
 * The summary of a user's battles, as BattleSummarizer computes it
 *
 * The property names are the column names of the query. The columns that a game does not have
 * (Splatoon 1 has only a few) are null, and so are the sums when there is no battle.
 * Rates and distributions keep the representation of the database value.
 */
final readonly class BattleSummary
{
    public int $battle_count;
    public ?int $battle_count_short;
    public ?int $win_short;
    public ?int $kd_present;
    public ?int $total_kill;
    public ?int $total_death;
    public ?int $special_present;
    public ?int $total_special;
    public ?int $assist_present;
    public ?int $total_assist;
    public ?int $inked_present;
    public ?int $total_inked;

    /** @var int|float|numeric-string|null */
    public int|float|string|null $wp;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $wp_short;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $min_kill;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $pct5_kill;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $q1_4_kill;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $median_kill;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $q3_4_kill;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $pct95_kill;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $max_kill;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $stddev_kill;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $min_death;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $pct5_death;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $q1_4_death;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $median_death;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $q3_4_death;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $pct95_death;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $max_death;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $stddev_death;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $min_special;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $pct5_special;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $q1_4_special;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $median_special;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $q3_4_special;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $pct95_special;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $max_special;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $stddev_special;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $min_assist;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $pct5_assist;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $q1_4_assist;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $median_assist;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $q3_4_assist;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $pct95_assist;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $max_assist;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $stddev_assist;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $min_inked;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $pct5_inked;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $q1_4_inked;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $median_inked;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $q3_4_inked;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $pct95_inked;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $max_inked;
    /** @var int|float|numeric-string|null */
    public int|float|string|null $stddev_inked;

    /**
     * @param array<mixed> $row
     */
    private function __construct(array $row)
    {
        $this->battle_count = TypeHelper::int($row['battle_count'] ?? null);
        $this->battle_count_short = self::count($row, 'battle_count_short');
        $this->win_short = self::count($row, 'win_short');
        $this->kd_present = self::count($row, 'kd_present');
        $this->total_kill = self::count($row, 'total_kill');
        $this->total_death = self::count($row, 'total_death');
        $this->special_present = self::count($row, 'special_present');
        $this->total_special = self::count($row, 'total_special');
        $this->assist_present = self::count($row, 'assist_present');
        $this->total_assist = self::count($row, 'total_assist');
        $this->inked_present = self::count($row, 'inked_present');
        $this->total_inked = self::count($row, 'total_inked');
        $this->wp = TypeHelper::numericOrNull($row['wp'] ?? null);
        $this->wp_short = TypeHelper::numericOrNull($row['wp_short'] ?? null);
        $this->min_kill = TypeHelper::numericOrNull($row['min_kill'] ?? null);
        $this->pct5_kill = TypeHelper::numericOrNull($row['pct5_kill'] ?? null);
        $this->q1_4_kill = TypeHelper::numericOrNull($row['q1_4_kill'] ?? null);
        $this->median_kill = TypeHelper::numericOrNull($row['median_kill'] ?? null);
        $this->q3_4_kill = TypeHelper::numericOrNull($row['q3_4_kill'] ?? null);
        $this->pct95_kill = TypeHelper::numericOrNull($row['pct95_kill'] ?? null);
        $this->max_kill = TypeHelper::numericOrNull($row['max_kill'] ?? null);
        $this->stddev_kill = TypeHelper::numericOrNull($row['stddev_kill'] ?? null);
        $this->min_death = TypeHelper::numericOrNull($row['min_death'] ?? null);
        $this->pct5_death = TypeHelper::numericOrNull($row['pct5_death'] ?? null);
        $this->q1_4_death = TypeHelper::numericOrNull($row['q1_4_death'] ?? null);
        $this->median_death = TypeHelper::numericOrNull($row['median_death'] ?? null);
        $this->q3_4_death = TypeHelper::numericOrNull($row['q3_4_death'] ?? null);
        $this->pct95_death = TypeHelper::numericOrNull($row['pct95_death'] ?? null);
        $this->max_death = TypeHelper::numericOrNull($row['max_death'] ?? null);
        $this->stddev_death = TypeHelper::numericOrNull($row['stddev_death'] ?? null);
        $this->min_special = TypeHelper::numericOrNull($row['min_special'] ?? null);
        $this->pct5_special = TypeHelper::numericOrNull($row['pct5_special'] ?? null);
        $this->q1_4_special = TypeHelper::numericOrNull($row['q1_4_special'] ?? null);
        $this->median_special = TypeHelper::numericOrNull($row['median_special'] ?? null);
        $this->q3_4_special = TypeHelper::numericOrNull($row['q3_4_special'] ?? null);
        $this->pct95_special = TypeHelper::numericOrNull($row['pct95_special'] ?? null);
        $this->max_special = TypeHelper::numericOrNull($row['max_special'] ?? null);
        $this->stddev_special = TypeHelper::numericOrNull($row['stddev_special'] ?? null);
        $this->min_assist = TypeHelper::numericOrNull($row['min_assist'] ?? null);
        $this->pct5_assist = TypeHelper::numericOrNull($row['pct5_assist'] ?? null);
        $this->q1_4_assist = TypeHelper::numericOrNull($row['q1_4_assist'] ?? null);
        $this->median_assist = TypeHelper::numericOrNull($row['median_assist'] ?? null);
        $this->q3_4_assist = TypeHelper::numericOrNull($row['q3_4_assist'] ?? null);
        $this->pct95_assist = TypeHelper::numericOrNull($row['pct95_assist'] ?? null);
        $this->max_assist = TypeHelper::numericOrNull($row['max_assist'] ?? null);
        $this->stddev_assist = TypeHelper::numericOrNull($row['stddev_assist'] ?? null);
        $this->min_inked = TypeHelper::numericOrNull($row['min_inked'] ?? null);
        $this->pct5_inked = TypeHelper::numericOrNull($row['pct5_inked'] ?? null);
        $this->q1_4_inked = TypeHelper::numericOrNull($row['q1_4_inked'] ?? null);
        $this->median_inked = TypeHelper::numericOrNull($row['median_inked'] ?? null);
        $this->q3_4_inked = TypeHelper::numericOrNull($row['q3_4_inked'] ?? null);
        $this->pct95_inked = TypeHelper::numericOrNull($row['pct95_inked'] ?? null);
        $this->max_inked = TypeHelper::numericOrNull($row['max_inked'] ?? null);
        $this->stddev_inked = TypeHelper::numericOrNull($row['stddev_inked'] ?? null);
    }

    /**
     * @param array<mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self($row);
    }

    /**
     * Returns the kills per battle of the battles that have the kills and deaths, or null without them
     */
    public function averageKills(): ?float
    {
        return $this->perBattleWithKillsAndDeaths($this->total_kill);
    }

    /**
     * Returns the deaths per battle of the battles that have the kills and deaths, or null without them
     */
    public function averageDeaths(): ?float
    {
        return $this->perBattleWithKillsAndDeaths($this->total_death);
    }

    /**
     * Returns the kills per death, INF for kills without deaths, or null for neither of them
     */
    public function killRatio(): ?float
    {
        [$kill, $death] = $this->killsAndDeaths();
        return match (true) {
            $kill === 0 && $death === 0 => null,
            $death === 0 => INF,
            default => $kill / $death,
        };
    }

    /**
     * Returns the share of the kills in the kills and deaths, or null for neither of them
     */
    public function killRate(): ?float
    {
        [$kill, $death] = $this->killsAndDeaths();
        return $kill + $death === 0 ? null : $kill / ($kill + $death);
    }

    private function perBattleWithKillsAndDeaths(?int $total): ?float
    {
        return ($this->kd_present ?? 0) > 0
            ? ($total ?? 0) / $this->kd_present
            : null;
    }

    /**
     * Returns the total kills and deaths, both 0 when no battle has them
     *
     * @return array{int, int}
     */
    private function killsAndDeaths(): array
    {
        return ($this->kd_present ?? 0) > 0
            ? [$this->total_kill ?? 0, $this->total_death ?? 0]
            : [0, 0];
    }

    /**
     * @param array<mixed> $row
     */
    private static function count(array $row, string $key): ?int
    {
        $value = $row[$key] ?? null;
        return $value === null ? null : TypeHelper::int($value);
    }
}
