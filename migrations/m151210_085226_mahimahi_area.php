<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m151210_085226_mahimahi_area extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('map', ['area' => 1950], ['key' => 'mahimahi']);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('map', ['area' => null], ['key' => 'mahimahi']);

        return true;
    }
}
