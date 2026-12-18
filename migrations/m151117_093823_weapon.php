<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\DeathReasonType;
use app\models\Special;
use app\models\Subweapon;
use app\models\WeaponType;
use yii\db\Migration;

final class m151117_093823_weapon extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('weapon', [
            'type_id' => TypeHelper::instanceOf(WeaponType::findOne(['key' => 'charger']), WeaponType::class)->id,
            'key' => 'bamboo14mk2',
            'name' => 'Bamboozler 14 Mk II',
            'subweapon_id' => TypeHelper::instanceOf(Subweapon::findOne(['key' => 'poison']), Subweapon::class)->id,
            'special_id' => TypeHelper::instanceOf(Special::findOne(['key' => 'supersensor']), Special::class)->id,
        ]);

        $this->insert('death_reason', [
            'type_id' => TypeHelper::instanceOf(DeathReasonType::findOne(['key' => 'main']), DeathReasonType::class)->id,
            'key' => 'bamboo14mk2',
            'name' => 'mboozler 14 Mk II',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('death_reason', ['key' => 'bamboo14mk2']);
        $this->delete('weapon', ['key' => 'bamboo14mk2']);

        return true;
    }
}
