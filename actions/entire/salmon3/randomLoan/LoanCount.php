<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\salmon3\randomLoan;

use app\models\SalmonWeapon3;

/**
 * The times that a weapon was loaned at random in a rotation
 *
 * The property names are those the view reads as the attributes of the grid.
 */
final readonly class LoanCount
{
    /**
     * @param string $key The key of the weapon
     * @param SalmonWeapon3|null $weapon The weapon, or null if it is not known
     */
    public function __construct(
        public string $key,
        public int $count,
        public ?SalmonWeapon3 $weapon,
    ) {
    }
}
