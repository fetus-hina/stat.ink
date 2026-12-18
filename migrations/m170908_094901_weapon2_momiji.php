<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m170908_094901_weapon2_momiji extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon('momiji', 'Custom Splattershot Jr.', 'shooter', 'robotbomb', 'amefurashi');

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('momiji');

        return true;
    }
}
