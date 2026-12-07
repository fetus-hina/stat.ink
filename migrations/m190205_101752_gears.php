<?php

/**
 * @copyright Copyright (C) 2015-2019 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\GearMigration;
use app\components\db\Migration;

final class m190205_101752_gears extends Migration
{
    use GearMigration;

    #[Override]
    public function safeUp()
    {
        foreach ($this->getGears() as $gearData) {
            $this->upGear2(...$gearData);
        }

        return true;
    }

    #[Override]
    public function safeDown()
    {
        foreach ($this->getGears() as $gearData) {
            $this->downGear2($gearData[0]);
        }

        return true;
    }

    /**
     * @return list<array{string, string, string, string, ?string, ?int}>
     */
    public function getGears(): array
    {
        return [
            [
                static::name2key('Koshien Bandana'),
                'Koshien Bandana',
                'headgear',
                'squidforce',
                'swim_speed_up',
                8013,
            ],
            [
                static::name2key('Octo Support Hoodie'),
                'Octo Support Hoodie',
                'clothing',
                'squidforce',
                'main_power_up',
                10011,
            ],
            [
                static::name2key('Office Attire'),
                'Office Attire',
                'clothing',
                'grizzco',
                null,
                21009,
            ],
        ];
    }
}
