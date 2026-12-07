<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\SalmonWeaponMigration;

final class m181103_124811_salmon_scope extends Migration
{
    use SalmonWeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upSalmonWeapons2([
            'splatscope',
            'liter4k_scope',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downSalmonWeapons2([
            'splatscope',
            'liter4k_scope',
        ]);

        return true;
    }
}
