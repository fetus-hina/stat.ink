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

final class m151009_073533_weapons extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('weapon', [
            'type_id' => TypeHelper::instanceOf(WeaponType::findOne(['key' => 'charger']), WeaponType::class)->id,
            'key' => 'liter3k_scope_custom',
            'name' => 'Custom E-liter 3K Scope',
            'subweapon_id' => TypeHelper::instanceOf(Subweapon::findOne(['key' => 'jumpbeacon']), Subweapon::class)->id,
            'special_id' => TypeHelper::instanceOf(Special::findOne(['key' => 'daioika']), Special::class)->id,
        ]);

        $this->insert('weapon', [
            'type_id' => TypeHelper::instanceOf(WeaponType::findOne(['key' => 'shooter']), WeaponType::class)->id,
            'key' => 'longblaster_custom',
            'name' => 'Custom Range Blaster',
            'subweapon_id' => TypeHelper::instanceOf(Subweapon::findOne(['key' => 'splashbomb']), Subweapon::class)->id,
            'special_id' => TypeHelper::instanceOf(Special::findOne(['key' => 'daioika']), Special::class)->id,
        ]);

        $mainWeapon = TypeHelper::instanceOf(DeathReasonType::findOne(['key' => 'main']), DeathReasonType::class)->id;
        $this->batchInsert('death_reason', ['type_id', 'key', 'name'], [
            [ $mainWeapon, 'liter3k_scope_custom', 'Custom E-liter 3K Scope' ],
            [ $mainWeapon, 'longblaster_custom', 'Custom Range Blaster' ],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete(
            'death_reason',
            ['in', 'key', ['liter3k_scope_custom', 'longblaster_custom']],
        );
        $this->delete(
            'weapon',
            ['in', 'key', ['liter3k_scope_custom', 'longblaster_custom']],
        );

        return true;
    }
}
