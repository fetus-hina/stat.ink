<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m170929_121048_campingshelter extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon(
            'campingshelter',
            'Tenta Brella',
            'brella',
            'jumpbeacon',
            'bubble',
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('campingshelter');

        return true;
    }
}
