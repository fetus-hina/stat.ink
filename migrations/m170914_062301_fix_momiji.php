<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m170914_062301_fix_momiji extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->update('weapon2', [
            'main_group_id' => $this->findWeaponId('wakaba'),
        ], [
            'key' => 'momiji',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('weapon2', [
            'main_group_id' => $this->findWeaponId('momiji'),
        ], [
            'key' => 'momiji',
        ]);

        return true;
    }
}
