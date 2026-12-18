<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m180208_090239_soytuber_custom extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon(
            'soytuber_custom',
            'Custom Goo Tuber',
            'charger',
            'curlingbomb',
            'jetpack',
            'soytuber',
            null,
            2061,
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('soytuber_custom');

        return true;
    }
}
