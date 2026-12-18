<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Ability;
use app\models\Brand;
use app\models\GearType;
use yii\db\Migration;

final class m160604_103816_corocoro_gear extends Migration
{
    #[Override]
    public function safeUp()
    {
        $zekko = TypeHelper::instanceOf(Brand::findOne(['key' => 'zekko']), Brand::class)->id;
        $this->batchInsert('gear', ['key', 'type_id', 'brand_id', 'name', 'ability_id'], [
            [
                'corocoro_cap',
                TypeHelper::instanceOf(GearType::findOne(['key' => 'headgear']), GearType::class)->id,
                $zekko,
                'CoroCoro Cap',
                TypeHelper::instanceOf(Ability::findOne(['key' => 'damage_up']), Ability::class)->id,
            ],
            [
                'corocoro_parka',
                TypeHelper::instanceOf(GearType::findOne(['key' => 'clothing']), GearType::class)->id,
                $zekko,
                'CoroCoro Parka',
                TypeHelper::instanceOf(Ability::findOne(['key' => 'cold_blooded']), Ability::class)->id,
            ],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('gear', [
            'key' => [
                'corocoro_cap',
                'corocoro_parka',
            ],
        ]);

        return true;
    }
}
