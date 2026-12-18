<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m170804_103326_weapon2_bold extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon('bold', 'Sploosh-o-matic', 'shooter', 'curlingbomb', 'chakuchi');

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('bold');

        return true;
    }
}
