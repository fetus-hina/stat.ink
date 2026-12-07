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

final class m160607_015542_weapon_bukichi2_3 extends Migration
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
                    'promodeler_pg',
                    'Aerospray PG',
                    TypeHelper::instanceOf(Subweapon::findOne(['key' => 'quickbomb']), Subweapon::class)->id,
                    TypeHelper::instanceOf(Special::findOne(['key' => 'daioika']), Special::class)->id,
                    new Expression("currval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'promodeler_mg']), Weapon::class)->id,
                ],
                [
                    new Expression("nextval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(WeaponType::findOne(['key' => 'splatling']), WeaponType::class)->id,
                    'barrelspinner_remix',
                    'Heavy Splatling Remix',
                    TypeHelper::instanceOf(Subweapon::findOne(['key' => 'splashbomb']), Subweapon::class)->id,
                    TypeHelper::instanceOf(Special::findOne(['key' => 'supershot']), Special::class)->id,
                    new Expression("currval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'barrelspinner']), Weapon::class)->id,
                ],
            ],
        );

        $type = TypeHelper::instanceOf(DeathReasonType::findOne(['key' => 'main']), DeathReasonType::class)->id;
        $this->batchInsert(
            'death_reason',
            ['type_id', 'key', 'name', 'weapon_id'],
            [
                [
                    $type,
                    'promodeler_pg',
                    'Aerospray PG',
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'promodeler_mg']), Weapon::class)->id,
                ],
                [
                    $type,
                    'barrelspinner_remix',
                    'Heavy Splatling Remix',
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'barrelspinner']), Weapon::class)->id,
                ],
            ],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $keys = [
            'promodeler_pg',
            'barrelspinner_remix',
        ];
        $this->delete('death_reason', ['key' => $keys]);
        $this->delete('weapon', ['key' => $keys]);

        return true;
    }
}
