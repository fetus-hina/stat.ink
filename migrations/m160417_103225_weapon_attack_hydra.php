<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\SplatoonVersion;
use app\models\Weapon;
use yii\db\Migration;

final class m160417_103225_weapon_attack_hydra extends Migration
{
    #[Override]
    public function safeUp()
    {
        $version = TypeHelper::instanceOf(SplatoonVersion::findOne(['tag' => '2.7.0']), SplatoonVersion::class)->id;
        $weapon = TypeHelper::instanceOf(Weapon::findOne(['key' => 'hydra']), Weapon::class)->id;
        $this->insert('weapon_attack', [
            'version_id' => $version,
            'main_weapon_id' => $weapon,
            'damage' => 35.0,
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $version = TypeHelper::instanceOf(SplatoonVersion::findOne(['tag' => '2.7.0']), SplatoonVersion::class)->id;
        $weapon = TypeHelper::instanceOf(Weapon::findOne(['key' => 'hydra']), Weapon::class)->id;
        $this->delete('weapon_attack', [
            'version_id' => $version,
            'main_weapon_id' => $weapon,
        ]);

        return true;
    }
}
