<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\WeaponMigration;

final class m180216_153944_screwslosher_neo extends Migration
{
    use WeaponMigration;

    #[Override]
    public function safeUp()
    {
        $this->upWeapon(
            'screwslosher_neo',
            'Sloshing Machine Neo',
            'slosher',
            'pointsensor',
            'pitcher',
            'screwslosher',
            null,
            3021,
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downWeapon('screwslosher_neo');

        return true;
    }
}
