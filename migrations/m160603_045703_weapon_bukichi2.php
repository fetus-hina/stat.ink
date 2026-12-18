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

final class m160603_045703_weapon_bukichi2 extends Migration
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
                    'longblaster_necro',
                    'Grim Range Blaster',
                    TypeHelper::instanceOf(Subweapon::findOne(['key' => 'quickbomb']), Subweapon::class)->id,
                    TypeHelper::instanceOf(Special::findOne(['key' => 'megaphone']), Special::class)->id,
                    new Expression("currval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'longblaster']), Weapon::class)->id,
                ],
                [
                    new Expression("nextval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(WeaponType::findOne(['key' => 'charger']), WeaponType::class)->id,
                    'splatcharger_bento',
                    'Bento Splat Charger',
                    TypeHelper::instanceOf(Subweapon::findOne(['key' => 'splashshield']), Subweapon::class)->id,
                    TypeHelper::instanceOf(Special::findOne(['key' => 'supersensor']), Special::class)->id,
                    new Expression("currval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'splatcharger']), Weapon::class)->id,
                ],
                [
                    new Expression("nextval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(WeaponType::findOne(['key' => 'charger']), WeaponType::class)->id,
                    'splatscope_bento',
                    'Bento Splatterscope',
                    TypeHelper::instanceOf(Subweapon::findOne(['key' => 'splashshield']), Subweapon::class)->id,
                    TypeHelper::instanceOf(Special::findOne(['key' => 'supersensor']), Special::class)->id,
                    new Expression("currval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'splatcharger']), Weapon::class)->id,
                ],
                [
                    new Expression("nextval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(WeaponType::findOne(['key' => 'shooter']), WeaponType::class)->id,
                    'nzap83',
                    'N-ZAP \'83',
                    TypeHelper::instanceOf(Subweapon::findOne(['key' => 'pointsensor']), Subweapon::class)->id,
                    TypeHelper::instanceOf(Special::findOne(['key' => 'daioika']), Special::class)->id,
                    new Expression("currval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'nzap85']), Weapon::class)->id,
                ],
                [
                    new Expression("nextval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(WeaponType::findOne(['key' => 'roller']), WeaponType::class)->id,
                    'splatroller_corocoro',
                    'CoroCoro Splat Roller',
                    TypeHelper::instanceOf(Subweapon::findOne(['key' => 'splashshield']), Subweapon::class)->id,
                    TypeHelper::instanceOf(Special::findOne(['key' => 'supershot']), Special::class)->id,
                    new Expression("currval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'splatroller']), Weapon::class)->id,
                ],
            ],
        );

        $type = TypeHelper::instanceOf(DeathReasonType::findOne(['key' => 'main']), DeathReasonType::class)->id;
        $this->batchInsert(
            'death_reason',
            ['type_id', 'key', 'name', 'weapon_id'],
            [
                [$type, 'longblaster_necro', 'Grim Range Blaster', TypeHelper::instanceOf(Weapon::findOne(['key' => 'longblaster_necro']), Weapon::class)->id],
                [
                    $type,
                    'splatcharger_bento',
                    'Bento Splat Charger',
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'splatcharger_bento']), Weapon::class)->id,
                ],
                [$type, 'splatscope_bento', 'Bento Splatterscope', TypeHelper::instanceOf(Weapon::findOne(['key' => 'splatscope_bento']), Weapon::class)->id],
                [$type, 'nzap83', 'N-ZAP \'83', TypeHelper::instanceOf(Weapon::findOne(['key' => 'nzap83']), Weapon::class)->id],
                [
                    $type,
                    'splatroller_corocoro',
                    'CoroCoro Splat Roller',
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'splatroller_corocoro']), Weapon::class)->id,
                ],
            ],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $keys = [
            'longblaster_necro',
            'splatcharger_bento',
            'splatscope_bento',
            'nzap83',
            'splatroller_corocoro',
        ];
        $this->delete('death_reason', ['key' => $keys]);
        $this->delete('weapon', ['key' => $keys]);

        return true;
    }
}
