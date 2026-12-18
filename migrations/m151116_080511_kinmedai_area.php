<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m151116_080511_kinmedai_area extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('map', ['area' => 2443], ['key' => 'kinmedai']);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('map', ['area' => null], ['key' => 'kinmedai']);

        return true;
    }
}
