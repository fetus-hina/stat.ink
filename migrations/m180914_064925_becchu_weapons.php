<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m180914_064925_becchu_weapons extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        foreach ($this->getWeapons() as $weaponData) {
            $this->upWeapon(...$weaponData);
        }

        return true;
    }

    #[Override]
    public function safeDown()
    {
        foreach ($this->getWeapons() as $weaponData) {
            $this->downWeapon($weaponData[0]);
        }

        return true;
    }

    /**
     * @return list<array{string, string, string, string, string, ?string, ?string, ?int}>
     */
    public function getWeapons(): array
    {
        return [
            ['sshooter_becchu', 'Kensa Splattershot', 'shooter', 'kyubanbomb', 'missile', 'sshooter', null, 42],
            ['splatroller_becchu', 'Kensa Splat Roller', 'roller', 'splashbomb', 'bubble', 'splatroller', null, 1012],
            ['splatcharger_becchu', 'Kensa Charger', 'charger', 'sprinkler', 'sphere', 'splatcharger', null, 2012],
            ['splatscope_becchu', 'Kensa Splatterscope', 'charger', 'sprinkler', 'sphere', 'splatcharger', null, 2022],
            ['maneuver_becchu', 'Kensa Splat Dualies', 'maneuver', 'kyubanbomb', 'sphere', 'maneuver', null, 5012],
        ];
    }
}
