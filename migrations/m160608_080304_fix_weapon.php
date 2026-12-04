<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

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
                'subweapon_id' => Subweapon::findOne(['key' => 'sprinkler'])->id,
                'special_id' => Special::findOne(['key' => 'megaphone'])->id,
            ],
            [
                'key' => 'barrelspinner_remix',
            ],
        );
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'weapon',
            [
                'subweapon_id' => Subweapon::findOne(['key' => 'splashbomb'])->id,
                'special_id' => Special::findOne(['key' => 'supershot'])->id,
            ],
            [
                'key' => 'barrelspinner_remix',
            ],
        );
    }
}
