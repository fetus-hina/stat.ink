<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m171117_110244_variable_foil extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon(
            'variableroller_foil',
            'Foil Flingza Roller',
            'roller',
            'kyubanbomb',
            'missile',
            'variableroller',
            null,
            1031,
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('variableroller_foil');

        return true;
    }
}
