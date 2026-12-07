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

final class m160108_090118_weapon extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('weapon', [
            'type_id' => TypeHelper::instanceOf(WeaponType::findOne(['key' => 'slosher']), WeaponType::class)->id,
            'key' => 'screwslosher_neo',
            'name' => 'Sloshing Machine Neo',
            'subweapon_id' => TypeHelper::instanceOf(Subweapon::findOne(['key' => 'pointsensor']), Subweapon::class)->id,
            'special_id' => TypeHelper::instanceOf(Special::findOne(['key' => 'supershot']), Special::class)->id,
        ]);

        $this->insert('death_reason', [
            'type_id' => TypeHelper::instanceOf(DeathReasonType::findOne(['key' => 'main']), DeathReasonType::class)->id,
            'key' => 'screwslosher_neo',
            'name' => 'Sloshing Machine Neo',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $keys = [
            'screwslosher_neo',
        ];
        $this->delete('death_reason', ['key' => $keys]);
        $this->delete('weapon', ['key' => $keys]);

        return true;
    }
}
