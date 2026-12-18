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

final class m151218_080954_weapon extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('weapon', [
            'type_id' => TypeHelper::instanceOf(WeaponType::findOne(['key' => 'slosher']), WeaponType::class)->id,
            'key' => 'hissen_hue',
            'name' => 'Tri-Slosher Nouveau',
            'subweapon_id' => TypeHelper::instanceOf(Subweapon::findOne(['key' => 'chasebomb']), Subweapon::class)->id,
            'special_id' => TypeHelper::instanceOf(Special::findOne(['key' => 'supersensor']), Special::class)->id,
        ]);

        $this->insert('death_reason', [
            'type_id' => TypeHelper::instanceOf(DeathReasonType::findOne(['key' => 'main']), DeathReasonType::class)->id,
            'key' => 'hissen_hue',
            'name' => 'Tri-Slosher Nouveau',
        ]);

        $this->insert('weapon', [
            'type_id' => TypeHelper::instanceOf(WeaponType::findOne(['key' => 'shooter']), WeaponType::class)->id,
            'key' => 'rapid_elite_deco',
            'name' => 'Rapid Blaster Pro Deco',
            'subweapon_id' => TypeHelper::instanceOf(Subweapon::findOne(['key' => 'poison']), Subweapon::class)->id,
            'special_id' => TypeHelper::instanceOf(Special::findOne(['key' => 'megaphone']), Special::class)->id,
        ]);

        $this->insert('death_reason', [
            'type_id' => TypeHelper::instanceOf(DeathReasonType::findOne(['key' => 'main']), DeathReasonType::class)->id,
            'key' => 'rapid_elite_deco',
            'name' => 'Rapid Blaster Pro Deco',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $keys = [
            'hissen_hue',
            'rapid_elite_deco',
        ];
        $this->delete('death_reason', ['key' => $keys]);
        $this->delete('weapon', ['key' => $keys]);

        return true;
    }
}
