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

final class m160411_084738_weapon extends Migration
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
                    TypeHelper::instanceOf(WeaponType::findOne(['key' => 'slosher']), WeaponType::class)->id,
                    'bucketslosher_soda',
                    'Soda Slosher',
                    TypeHelper::instanceOf(Subweapon::findOne(['key' => 'splashbomb']), Subweapon::class)->id,
                    TypeHelper::instanceOf(Special::findOne(['key' => 'supershot']), Special::class)->id,
                    new Expression("currval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'bucketslosher']), Weapon::class)->id,
                ],
                [
                    new Expression("nextval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(WeaponType::findOne(['key' => 'charger']), WeaponType::class)->id,
                    'bamboo14mk3',
                    'Bamboozler 14 Mk III',
                    TypeHelper::instanceOf(Subweapon::findOne(['key' => 'quickbomb']), Subweapon::class)->id,
                    TypeHelper::instanceOf(Special::findOne(['key' => 'tornado']), Special::class)->id,
                    new Expression("currval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'bamboo14mk1']), Weapon::class)->id,
                ],
                [
                    new Expression("nextval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(WeaponType::findOne(['key' => 'roller']), WeaponType::class)->id,
                    'dynamo_burned',
                    'Tempered Dynamo Roller',
                    TypeHelper::instanceOf(Subweapon::findOne(['key' => 'chasebomb']), Subweapon::class)->id,
                    TypeHelper::instanceOf(Special::findOne(['key' => 'megaphone']), Special::class)->id,
                    new Expression("currval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'dynamo']), Weapon::class)->id,
                ],
                [
                    new Expression("nextval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(WeaponType::findOne(['key' => 'splatling']), WeaponType::class)->id,
                    'splatspinner_repair',
                    'Refurbished Mini Splatling',
                    TypeHelper::instanceOf(Subweapon::findOne(['key' => 'quickbomb']), Subweapon::class)->id,
                    TypeHelper::instanceOf(Special::findOne(['key' => 'bombrush']), Special::class)->id,
                    new Expression("currval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'splatspinner']), Weapon::class)->id,
                ],
            ],
        );

        $type = TypeHelper::instanceOf(DeathReasonType::findOne(['key' => 'main']), DeathReasonType::class)->id;
        $this->batchInsert(
            'death_reason',
            ['type_id', 'key', 'name', 'weapon_id'],
            [
                [$type, 'bucketslosher_soda', 'Soda Slosher', TypeHelper::instanceOf(Weapon::findOne(['key' => 'bucketslosher_soda']), Weapon::class)->id],
                [$type, 'bamboo14mk3', 'Bamboozler 14 Mk III', TypeHelper::instanceOf(Weapon::findOne(['key' => 'bamboo14mk3']), Weapon::class)->id],
                [$type, 'dynamo_burned', 'Tempered Dynamo Roller', TypeHelper::instanceOf(Weapon::findOne(['key' => 'dynamo_burned']), Weapon::class)->id],
                [
                    $type,
                    'splatspinner_repair',
                    'Refurbished Mini Splatling',
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'splatspinner_repair']), Weapon::class)->id,
                ],
            ],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $keys = [
            'bucketslosher_soda',
            'bamboo14mk3',
            'dynamo_burned',
            'splatspinner_repair',
        ];
        $this->delete('death_reason', ['key' => $keys]);
        $this->delete('weapon', ['key' => $keys]);

        return true;
    }
}
