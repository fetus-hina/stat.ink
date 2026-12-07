<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m180323_085210_splatspinner_collabo extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon(
            'splatspinner_collabo',
            'Zink Mini Splatling',
            'splatling',
            'curlingbomb',
            'amefurashi',
            'splatspinner',
            null,
            4001,
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('splatspinner_collabo');

        return true;
    }
}
