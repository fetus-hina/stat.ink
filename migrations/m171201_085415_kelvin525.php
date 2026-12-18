<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m171201_085415_kelvin525 extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon(
            'kelvin525',
            'Glooga Dualies',
            'maneuver',
            'trap',
            'jetpack',
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('kelvin525');

        return true;
    }
}
