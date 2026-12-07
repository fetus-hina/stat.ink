<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Special;
use app\models\Subweapon;
use yii\db\Migration;

final class m160608_080304_fix_weapon extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'weapon',
            [
                'subweapon_id' => TypeHelper::instanceOf(Subweapon::findOne(['key' => 'sprinkler']), Subweapon::class)->id,
                'special_id' => TypeHelper::instanceOf(Special::findOne(['key' => 'megaphone']), Special::class)->id,
            ],
            [
                'key' => 'barrelspinner_remix',
            ],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'weapon',
            [
                'subweapon_id' => TypeHelper::instanceOf(Subweapon::findOne(['key' => 'splashbomb']), Subweapon::class)->id,
                'special_id' => TypeHelper::instanceOf(Special::findOne(['key' => 'supershot']), Special::class)->id,
            ],
            [
                'key' => 'barrelspinner_remix',
            ],
        );

        return true;
    }
}
