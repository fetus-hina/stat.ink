<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\GearMigration;
use app\components\db\Migration;

final class m180616_120011_oldtimyclothes extends Migration
{
    use GearMigration;

    #[Override]
    public function safeUp()
    {
        $this->upGear2(
            static::name2key('Old-Timey Clothes'),
            'Old-Timey Clothes',
            'clothing',
            static::name2key('Cuttlegear'),
            static::name2key('Thermal Ink'),
            27106,
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downGear2(static::name2key('Old-Timey Clothes'));

        return true;
    }
}
