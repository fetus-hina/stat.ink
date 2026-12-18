<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m180406_083523_clashblaster_neo extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon(
            'clashblaster_neo',
            'Clash Blaster Neo',
            'blaster',
            'curlingbomb',
            'missile',
            'clashblaster',
            null,
            231,
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('clashblaster_neo');

        return true;
    }
}
