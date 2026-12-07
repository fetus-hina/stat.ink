<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\GearMigration;
use app\components\db\Migration;

final class m171215_094600_corocoro_gears extends Migration
{
    use GearMigration;

    #[Override]
    public function safeUp()
    {
        $this->upGear2(
            self::name2key('Imperial Kaiser'),
            'Imperial Kaiser',
            'shoes',
            'enperry',
            'swim_speed_up',
            2021,
        );
        $this->upGear2(
            self::name2key('Kaiser Cuff'),
            'Kaiser Cuff',
            'headgear',
            'enperry',
            'ink_saver_main',
            10000,
        );
        $this->upGear2(
            self::name2key('King Bench Kaiser'),
            'King Bench Kaiser',
            'clothing',
            'enperry',
            'run_speed_up',
            5032,
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $list = [
            self::name2key('Imperial Kaiser'),
            self::name2key('Kaiser Cuff'),
            self::name2key('King Bench Kaiser'),
        ];
        foreach ($list as $key) {
            $this->downGear2($key);
        }

        return true;
    }
}
