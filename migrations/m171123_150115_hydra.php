<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m171123_150115_hydra extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon(
            'hydra',
            'Hydra Splatling',
            'splatling',
            'robotbomb',
            'chakuchi',
            null,
            null,
            4020,
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('hydra');

        return true;
    }
}
