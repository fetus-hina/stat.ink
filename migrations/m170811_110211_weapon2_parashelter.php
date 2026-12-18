<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m170811_110211_weapon2_parashelter extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon('parashelter', 'Splat Brella', 'brella', 'sprinkler', 'amefurashi');
        $this->upWeapon(
            'heroshelter_replica',
            'Hero Brella Replica',
            'brella',
            'sprinkler',
            'amefurashi',
            'parashelter',
            'parashelter',
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('heroshelter_replica');
        $this->downWeapon('parashelter');

        return true;
    }
}
