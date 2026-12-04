<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\SplatoonVersion;
use app\models\Weapon;
use yii\db\Migration;

final class m160417_103225_weapon_attack_hydra extends Migration
{
    #[Override]
    public function safeUp()
    {
        $version = SplatoonVersion::findOne(['tag' => '2.7.0'])->id;
        $weapon = Weapon::findOne(['key' => 'hydra'])->id;
        $this->insert('weapon_attack', [
            'version_id' => $version,
            'main_weapon_id' => $weapon,
            'damage' => 35.0,
        ]);
    }

    #[Override]
    public function safeDown()
    {
        $version = SplatoonVersion::findOne(['tag' => '2.7.0'])->id;
        $weapon = Weapon::findOne(['key' => 'hydra'])->id;
        $this->delete('weapon_attack', [
            'version_id' => $version,
            'main_weapon_id' => $weapon,
        ]);
    }
}
