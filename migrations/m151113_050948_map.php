<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m151113_050948_map extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert('map', ['key', 'name'], [
            ['kinmedai', 'Museum d\'Alfonsino'],
            ['mahimahi', 'Mahi-Mahi Resort'],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('map', ['key' => ['kinmedai', 'mahimahi']]);

        return true;
    }
}
