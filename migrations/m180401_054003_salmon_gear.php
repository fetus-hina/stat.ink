<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\GearMigration;
use app\components\db\Migration;

final class m180401_054003_salmon_gear extends Migration
{
    use GearMigration;

    #[Override]
    public function safeUp()
    {
        $this->upGear2(
            static::name2key('Oceanic Hard Hat'),
            'Oceanic Hard Hat',
            'headgear',
            static::name2key('Grizzco'),
            null,
            21006,
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downGear2(
            static::name2key('Oceanic Hard Hat'),
        );

        return true;
    }
}
