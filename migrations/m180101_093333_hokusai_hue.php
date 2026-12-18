<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m180101_093333_hokusai_hue extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon(
            'hokusai_hue',
            'Octobrush Nouveau',
            'brush',
            'jumpbeacon',
            'missile',
            'hokusai',
            null,
            1111,
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('hokusai_hue');

        return true;
    }
}
