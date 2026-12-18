<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m170922_092151_rapid_elite extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon(
            'rapid_elite',
            'Rapid Blaster Pro',
            'blaster',
            'poisonmist',
            'amefurashi',
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('rapid_elite');

        return true;
    }
}
