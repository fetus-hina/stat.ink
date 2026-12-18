<?php

/**
 * @copyright Copyright (C) 2015-2019 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\GearMigration;
use app\components\db\Migration;

final class m190401_012905_spring_fest extends Migration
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
        return array_merge(
            $this->getHeadgears(),
            $this->getShoes(),
        );
    }

    /**
     * @return list<array{string, string, string, string, null, null}>
     */
    private function getHeadgears(): array
    {
        return array_map(
            static fn (string $name): array => [
                static::name2key($name),
                $name,
                'headgear',
                'squidforce', // not verified
                null, // ability
                null, // splatnet
            ],
            [
                'Orange Novelty Visor',
                'Pink Novelty Visor',
                'Purple Novelty Visor',
                'Green Novelty Visor',
            ],
        );
    }

    /**
     * @return list<array{string, string, string, string, null, null}>
     */
    private function getShoes(): array
    {
        return array_map(
            static fn (string $name): array => [
                static::name2key($name),
                $name,
                'shoes',
                'squidforce', // not verified
                null, // ability
                null, // splatnet
            ],
            [
                'Pearl-Scout Lace-Ups',
                'Pearlescent Squidkid IV',
                'Marination Lace-Ups',
                'Rina Squidkid IV',
                'Pearl Punk Crowns',
                'New-Day Arrows',
                'Trooper Power Stripes',
                'Midnight Slip-Ons',
            ],
        );
    }
}
