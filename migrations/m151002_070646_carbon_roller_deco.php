<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Special;
use app\models\Subweapon;
use app\models\WeaponType;
use yii\db\Migration;

final class m151002_070646_carbon_roller_deco extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('weapon', [
            'type_id' => TypeHelper::instanceOf(WeaponType::findOne(['key' => 'roller']), WeaponType::class)->id,
            'key' => 'carbon_deco',
            'name' => 'Carbon Roller Deco',
            'subweapon_id' => TypeHelper::instanceOf(Subweapon::findOne(['key' => 'chasebomb']), Subweapon::class)->id,
            'special_id' => TypeHelper::instanceOf(Special::findOne(['key' => 'bombrush']), Special::class)->id,
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('weapon', 'key = :key', [':key' => 'carbon_deco']);

        return true;
    }
}
