<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\weaponsUse;

use DateTimeImmutable;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use app\models\WeaponCompareForm;

use function range;

/**
 * The uses of the compared weapons of Splatoon 1 in a week
 */
final readonly class WeekUses
{
    /**
     * @param DateTimeImmutable $weekStart The start of the ISO week
     * @param array<int, array{uses: int, battles: int}> $weapons By the number of the weapon in the form,
     *   for the selected ones: the battles of the weapon, and the battles of its rule
     */
    public function __construct(
        public DateTimeImmutable $weekStart,
        public array $weapons,
    ) {
    }

    /**
     * Reads a row of the query, which has the columns w{number} and b{number} for the selected weapons
     *
     * @param array<mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $weapons = [];
        foreach (range(1, WeaponCompareForm::NUMBER) as $number) {
            if (isset($row["w{$number}"], $row["b{$number}"])) {
                $weapons[$number] = [
                    'uses' => TypeHelper::int($row["w{$number}"]),
                    'battles' => TypeHelper::int($row["b{$number}"]),
                ];
            }
        }

        return new self(
            DateTimeHelper::isoWeekStart(TypeHelper::int($row['isoyear'] ?? null), TypeHelper::int($row['isoweek'] ?? null)),
            $weapons,
        );
    }

    /**
     * Returns the percentage of the battles of its rule that used the weapon,
     * or null without battles or when the weapon is not selected
     */
    public function usePct(int $number): int|float|null
    {
        $weapon = $this->weapons[$number] ?? null;
        return $weapon !== null && $weapon['battles'] > 0
            ? $weapon['uses'] * 100 / $weapon['battles']
            : null;
    }
}
