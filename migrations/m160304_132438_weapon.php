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

final class m160304_132438_weapon extends Migration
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
                    TypeHelper::instanceOf(WeaponType::findOne(['key' => 'shooter']), WeaponType::class)->id,
                    'sshooter_wasabi',
                    'Wasabi Splattershot',
                    TypeHelper::instanceOf(Subweapon::findOne(['key' => 'splashbomb']), Subweapon::class)->id,
                    TypeHelper::instanceOf(Special::findOne(['key' => 'tornado']), Special::class)->id,
                    new Expression("currval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'sshooter']), Weapon::class)->id,
                ],
                [
                    new Expression("nextval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(WeaponType::findOne(['key' => 'shooter']), WeaponType::class)->id,
                    'prime_berry',
                    'Berry Splattershot Pro',
                    TypeHelper::instanceOf(Subweapon::findOne(['key' => 'kyubanbomb']), Subweapon::class)->id,
                    TypeHelper::instanceOf(Special::findOne(['key' => 'bombrush']), Special::class)->id,
                    new Expression("currval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'prime']), Weapon::class)->id,
                ],
                [
                    new Expression("nextval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(WeaponType::findOne(['key' => 'charger']), WeaponType::class)->id,
                    'squiclean_g',
                    'Fresh Squiffer',
                    TypeHelper::instanceOf(Subweapon::findOne(['key' => 'kyubanbomb']), Subweapon::class)->id,
                    TypeHelper::instanceOf(Special::findOne(['key' => 'daioika']), Special::class)->id,
                    new Expression("currval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'squiclean_a']), Weapon::class)->id,
                ],
            ],
        );

        $type = TypeHelper::instanceOf(DeathReasonType::findOne(['key' => 'main']), DeathReasonType::class)->id;
        $this->batchInsert(
            'death_reason',
            ['type_id', 'key', 'name', 'weapon_id'],
            [
                [ $type, 'sshooter_wasabi', 'Wasabi Splattershot', TypeHelper::instanceOf(Weapon::findOne(['key' => 'sshooter_wasabi']), Weapon::class)->id ],
                [ $type, 'prime_berry', 'Berry Splattershot Pro',TypeHelper::instanceOf(Weapon::findOne(['key' => 'prime_berry']), Weapon::class)->id ],
                [ $type, 'squiclean_g', 'Fresh Squiffer', TypeHelper::instanceOf(Weapon::findOne(['key' => 'squiclean_g']), Weapon::class)->id ],
            ],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('death_reason', ['key' => ['sshooter_wasabi', 'prime_berry', 'squiclean_g']]);
        $this->delete('weapon', ['key' => ['sshooter_wasabi', 'prime_berry', 'squiclean_g']]);

        return true;
    }
}
