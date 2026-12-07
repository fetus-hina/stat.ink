<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m171102_120015_custom_jetsweeper extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon(
            'jetsweeper_custom',
            'Custom Jet Squelcher',
            'shooter',
            'quickbomb',
            'presser',
            'jetsweeper',
            null,
            91,
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('jetsweeper_custom');

        return true;
    }
}
