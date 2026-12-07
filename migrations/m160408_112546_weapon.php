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
use app\models\Weapon;
use app\models\WeaponType;
use yii\db\Expression;
use yii\db\Migration;

final class m160408_112546_weapon extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert(
            'weapon',
            ['id', 'type_id', 'key', 'name', 'subweapon_id', 'special_id', 'canonical_id', 'main_group_id'],
            [
                [
                    new Expression("nextval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(WeaponType::findOne(['key' => 'roller']), WeaponType::class)->id,
                    'pablo_permanent',
                    'Permanent Inkbrush',
                    TypeHelper::instanceOf(Subweapon::findOne(['key' => 'splashbomb']), Subweapon::class)->id,
                    TypeHelper::instanceOf(Special::findOne(['key' => 'daioika']), Special::class)->id,
                    new Expression("currval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'pablo']), Weapon::class)->id,
                ],
            ],
        );

        $type = TypeHelper::instanceOf(DeathReasonType::findOne(['key' => 'main']), DeathReasonType::class)->id;
        $this->batchInsert(
            'death_reason',
            ['type_id', 'key', 'name', 'weapon_id'],
            [
                [ $type, 'pablo_permanent', 'Permanent Inkbrush', TypeHelper::instanceOf(Weapon::findOne(['key' => 'pablo_permanent']), Weapon::class)->id ],
            ],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('death_reason', ['key' => 'pablo_permanent']);
        $this->delete('weapon', ['key' => 'pablo_permanent']);

        return true;
    }
}
