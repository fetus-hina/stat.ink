<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m180301_103246_quadhopper_black extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon(
            'quadhopper_black',
            'Dark Tetra Dualies',
            'maneuver',
            'robotbomb',
            'chakuchi',
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('quadhopper_black');

        return true;
    }
}
