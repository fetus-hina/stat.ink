<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m180309_093012_bold_neo extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon(
            'bold_neo',
            'Neo Sploosh-o-matic',
            'shooter',
            'jumpbeacon',
            'missile',
            'bold',
            null,
            1,
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('bold_neo');

        return true;
    }
}
