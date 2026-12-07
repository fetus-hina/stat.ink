<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m171021_104605_longblaster_splatnet extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('weapon2', ['splatnet' => 220], ['key' => 'longblaster']);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('weapon2', ['splatnet' => null], ['key' => 'longblaster']);

        return true;
    }
}
