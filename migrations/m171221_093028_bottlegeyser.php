<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m171221_093028_bottlegeyser extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon(
            'bottlegeyser',
            'Squeezer',
            'shooter',
            'splashshield',
            'presser',
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('bottlegeyser');

        return true;
    }
}
