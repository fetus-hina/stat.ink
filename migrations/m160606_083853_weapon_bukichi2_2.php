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

final class m160606_083853_weapon_bukichi2_2 extends Migration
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
                    'h3reelgun_cherry',
                    'Cherry H-3 Nozzlenose',
                    TypeHelper::instanceOf(Subweapon::findOne(['key' => 'splashshield']), Subweapon::class)->id,
                    TypeHelper::instanceOf(Special::findOne(['key' => 'barrier']), Special::class)->id,
                    new Expression("currval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'h3reelgun']), Weapon::class)->id,
                ],
                [
                    new Expression("nextval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(WeaponType::findOne(['key' => 'shooter']), WeaponType::class)->id,
                    'bold_7',
                    'Sploosh-o-matic 7',
                    TypeHelper::instanceOf(Subweapon::findOne(['key' => 'splashbomb']), Subweapon::class)->id,
                    TypeHelper::instanceOf(Special::findOne(['key' => 'supershot']), Special::class)->id,
                    new Expression("currval('weapon_id_seq'::regclass)"),
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'bold']), Weapon::class)->id,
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
                    'h3reelgun_cherry',
                    'Cherry H-3 Nozzlenose',
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'h3reelgun_cherry']), Weapon::class)->id,
                ],
                [
                    $type,
                    'bold_7',
                    'Sploosh-o-matic 7',
                    TypeHelper::instanceOf(Weapon::findOne(['key' => 'bold']), Weapon::class)->id,
                ],
            ],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $keys = [
            'h3reelgun_cherry',
            'bold_7',
        ];
        $this->delete('death_reason', ['key' => $keys]);
        $this->delete('weapon', ['key' => $keys]);

        return true;
    }
}
