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

final class m151106_111707_weapon extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('weapon', [
            'type_id' => TypeHelper::instanceOf(WeaponType::findOne(['key' => 'splatling']), WeaponType::class)->id,
            'key' => 'barrelspinner_deco',
            'name' => 'Heavy Splatling Deco',
            'subweapon_id' => TypeHelper::instanceOf(Subweapon::findOne(['key' => 'pointsensor']), Subweapon::class)->id,
            'special_id' => TypeHelper::instanceOf(Special::findOne(['key' => 'daioika']), Special::class)->id,
        ]);

        $this->insert('death_reason', [
            'type_id' => TypeHelper::instanceOf(DeathReasonType::findOne(['key' => 'main']), DeathReasonType::class)->id,
            'key' => 'barrelspinner_deco',
            'name' => 'Heavy Splatling Deco',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('death_reason', ['key' => 'barrelspinner_deco']);
        $this->delete('weapon', ['key' => 'barrelspinner_deco']);

        return true;
    }
}
