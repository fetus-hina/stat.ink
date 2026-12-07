<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\GearMigration;
use app\components\db\Migration;

final class m171202_104249_angry_rain_boots extends Migration
{
    use GearMigration;

    #[Override]
    public function safeUp()
    {
        $this->upGear2(
            static::name2key('Angry Rain Boots'),
            'Angry Rain Boots',
            'shoes',
            static::name2key('Grizzco'),
            null,
            21001,
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downGear2(
            static::name2key('Angry Rain Boots'),
        );

        return true;
    }
}
