<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m180223_112003_nova_neo extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon(
            'nova_neo',
            'Luna Blaster Neo',
            'blaster',
            'trap',
            'pitcher',
            'nova',
            null,
            201,
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('nova_neo');

        return true;
    }
}
