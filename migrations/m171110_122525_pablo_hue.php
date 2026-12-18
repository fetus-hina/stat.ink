<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m171110_122525_pablo_hue extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon(
            'publo_hue',
            'Inkbrush Nouveau',
            'brush',
            'trap',
            'sphere',
            'pablo',
            null,
            1101,
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('publo_hue');

        return true;
    }
}
