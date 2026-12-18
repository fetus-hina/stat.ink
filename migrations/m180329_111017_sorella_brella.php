<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m180329_111017_sorella_brella extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon(
            'parashelter_sorella',
            'Sorella Brella',
            'brella',
            'robotbomb',
            'pitcher',
            'parashelter',
            null,
            6001,
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('parashelter_sorella');

        return true;
    }
}
