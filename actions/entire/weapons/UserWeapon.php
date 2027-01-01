<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire\weapons;

use app\models\Weapon;

/**
 * A weapon and the number of users whose favorite weapon it is
 */
final readonly class UserWeapon
{
    public function __construct(
        public int $weapon_id,
        public int $user_count,
        public ?Weapon $weapon,
    ) {
    }
}
