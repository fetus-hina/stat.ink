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

final class m151016_062505_weapon extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('weapon', [
            'type_id' => TypeHelper::instanceOf(WeaponType::findOne(['key' => 'shooter']), WeaponType::class)->id,
            'key' => 'rapid_elite',
            'name' => 'Rapid Blaster Pro',
            'subweapon_id' => TypeHelper::instanceOf(Subweapon::findOne(['key' => 'chasebomb']), Subweapon::class)->id,
            'special_id' => TypeHelper::instanceOf(Special::findOne(['key' => 'supershot']), Special::class)->id,
        ]);

        $mainWeapon = TypeHelper::instanceOf(DeathReasonType::findOne(['key' => 'main']), DeathReasonType::class)->id;
        $this->insert('death_reason', [
            'type_id' => $mainWeapon,
            'key' => 'rapid_elite',
            'name' => 'Rapid Blaster Pro',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('death_reason', ['key' => 'rapid_elite']);
        $this->delete('weapon', ['key' => 'rapid_elite']);

        return true;
    }
}
